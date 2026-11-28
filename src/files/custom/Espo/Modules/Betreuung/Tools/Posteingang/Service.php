<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Posteingang;

use Espo\Core\Acl;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Entities\User;
use Espo\Modules\Betreuung\Tools\Paperless\Client;
use Espo\Modules\Betreuung\Tools\Paperless\TagSync;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use stdClass;

/**
 * Posteingang: documents tagged as inbox in paperless-ngx, processed one by one.
 */
class Service
{
    public const SCOPE = 'BetreuungPosteingang';

    private const LIST_FIELDS = 'id,title,created,added,tags,correspondent,document_type,original_file_name,page_count';

    public function __construct(
        private Client $client,
        private TagSync $tagSync,
        private EntityManager $entityManager,
        private Acl $acl,
        private User $user,
    ) {}

    /**
     * @throws Forbidden
     * @throws Error
     */
    public function getList(): stdClass
    {
        $this->checkAccess();

        $data = $this->client->json('GET', 'documents/', [
            'is_in_inbox' => 'true',
            'ordering' => 'added',
            'page_size' => 100,
            'fields' => self::LIST_FIELDS,
        ]);

        $list = $data['results'] ?? [];
        $personMap = $this->getPersonMap(array_merge(...array_map(fn ($d) => $d['tags'] ?? [], $list)));

        foreach ($list as &$doc) {
            $doc['betreute'] = $this->pickPersons($doc['tags'] ?? [], $personMap);
        }

        return (object) [
            'total' => $data['count'] ?? count($list),
            'list' => $list,
            'paperlessUrl' => $this->client->getPublicUrl(),
        ];
    }

    /**
     * @throws Forbidden
     * @throws Error
     */
    public function getDocument(int $id): stdClass
    {
        $this->checkAccess();

        $doc = $this->client->json('GET', "documents/$id/", [
            'fields' => self::LIST_FIELDS . ',content',
        ]);
        $suggestions = $this->client->json('GET', "documents/$id/suggestions/");

        $tagIds = array_unique(array_merge($doc['tags'] ?? [], $suggestions['tags'] ?? []));
        $persons = $this->pickPersons($tagIds, $this->getPersonMap($tagIds));

        $content = trim(preg_replace('/\s+/u', ' ', (string) ($doc['content'] ?? '')));
        unset($doc['content']);

        return (object) [
            'document' => $doc,
            'excerpt' => mb_substr($content, 0, 600),
            'betreute' => $persons,
            'correspondentId' => $doc['correspondent'] ?? ($suggestions['correspondents'][0] ?? null),
            'documentTypeId' => $doc['document_type'] ?? ($suggestions['document_types'][0] ?? null),
            'dates' => $suggestions['dates'] ?? [],
            'paperlessUrl' => $this->client->getPublicUrl(),
        ];
    }

    /**
     * Correspondents and document types for the dropdowns.
     *
     * @throws Forbidden
     * @throws Error
     */
    public function getOptions(): stdClass
    {
        $this->checkAccess();

        $map = fn (array $item) => ['id' => $item['id'], 'name' => $item['name']];

        return (object) [
            'correspondents' => array_map($map, $this->client->all('correspondents/', ['ordering' => 'name'])),
            'documentTypes' => array_map($map, $this->client->all('document_types/', ['ordering' => 'name'])),
        ];
    }

    /**
     * Assign one inbox document to a betreute Person; optionally create a Vorgang and a Frist.
     *
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     * @throws Error
     */
    public function assign(int $id, stdClass $data): stdClass
    {
        $this->checkAccess();

        $betreuter = $this->entityManager->getEntityById('Betreuter', (string) ($data->betreuterId ?? ''));

        if (!$betreuter) {
            throw new BadRequest('Bitte eine betreute Person auswählen.');
        }

        if (!$this->acl->checkEntityRead($betreuter)) {
            throw new Forbidden('Kein Zugriff auf diese betreute Person.');
        }

        $vorgang = $data->vorgang ?? (object) ['mode' => 'none'];
        $task = $data->task ?? null;

        if (($vorgang->mode ?? 'none') === 'new' && !$this->acl->checkScope('Case', Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, Vorgänge anzulegen.');
        }

        if (!empty($task->enabled) && !$this->acl->checkScope('Task', Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, Aufgaben anzulegen.');
        }

        // 1. paperless: person tag on, inbox tags off, metadata.
        $personTagId = $betreuter->get('paperlessTagId') ?: $this->tagSync->sync($betreuter);

        if (!$personTagId) {
            throw new Error('paperless-Tag der Person konnte nicht angelegt werden.');
        }

        $doc = $this->client->json('GET', "documents/$id/", ['fields' => 'id,title,tags']);
        $inboxTagIds = array_column(
            array_filter($this->client->all('tags/'), fn ($t) => !empty($t['is_inbox_tag'])),
            'id'
        );

        $tags = array_values(array_unique(array_merge(
            array_diff($doc['tags'] ?? [], $inboxTagIds),
            [(int) $personTagId]
        )));

        $patch = ['tags' => $tags];
        $title = trim((string) ($data->title ?? ''));

        if ($title !== '') {
            $patch['title'] = mb_substr($title, 0, 128);
        }

        if (property_exists($data, 'correspondentId')) {
            $patch['correspondent'] = $data->correspondentId ? (int) $data->correspondentId : null;
        }

        if (property_exists($data, 'documentTypeId')) {
            $patch['document_type'] = $data->documentTypeId ? (int) $data->documentTypeId : null;
        }

        $this->client->json('PATCH', "documents/$id/", [], $patch);

        $title = $patch['title'] ?? $doc['title'];
        $docUrl = $this->client->getPublicUrl() . "/documents/$id/details";
        $teamsIds = $betreuter->getLinkMultipleIdList('teams');
        $result = (object) ['caseId' => null, 'taskId' => null];

        // 2. EspoCRM: Vorgang (optional).
        $case = null;

        if (($vorgang->mode ?? 'none') === 'new') {
            $name = trim((string) ($vorgang->name ?? '')) ?: $title;
            $case = $this->entityManager->createEntity('Case', [
                'name' => mb_substr($name, 0, 255),
                'vorgangsart' => $vorgang->vorgangsart ?? null,
                'status' => 'New',
                'betreuterId' => $betreuter->getId(),
                'assignedUserId' => $this->user->getId(),
                'teamsIds' => $teamsIds,
                'description' => "Schriftstück: $title\n$docUrl",
            ]);
        } elseif (($vorgang->mode ?? 'none') === 'existing' && !empty($vorgang->id)) {
            $case = $this->entityManager->getEntityById('Case', (string) $vorgang->id);

            if (!$case || !$this->acl->checkEntityRead($case)) {
                throw new Forbidden('Kein Zugriff auf diesen Vorgang.');
            }
        }

        $result->caseId = $case?->getId();

        // 3. EspoCRM: Frist als Aufgabe (optional).
        if (!empty($task->enabled)) {
            $date = (string) ($task->date ?? '');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new BadRequest('Bitte ein gültiges Fristdatum angeben.');
            }

            $taskEntity = $this->entityManager->createEntity('Task', [
                'name' => mb_substr(trim((string) ($task->name ?? '')) ?: "Frist: $title", 0, 255),
                'status' => 'Not Started',
                'dateEndDate' => $date,
                'fristart' => $task->fristart ?? null,
                'parentType' => $case ? 'Case' : 'Betreuter',
                'parentId' => $case ? $case->getId() : $betreuter->getId(),
                'assignedUserId' => $this->user->getId(),
                'teamsIds' => $teamsIds,
                'description' => "Schriftstück: $title\n$docUrl",
            ]);

            $result->taskId = $taskEntity->getId();
        }

        // 4. Verlauf der Person.
        $post = "Schriftstück zugeordnet: **$title**\n$docUrl";

        if ($case) {
            $post .= "\nVorgang: " . $case->get('name');
        }

        if (!empty($task->enabled)) {
            $post .= "\nFrist: " . date('d.m.Y', strtotime((string) $task->date));
        }

        $this->entityManager->createEntity('Note', [
            'type' => 'Post',
            'parentType' => 'Betreuter',
            'parentId' => $betreuter->getId(),
            'post' => $post,
            'createdById' => $this->user->getId(),
        ]);

        return $result;
    }

    /**
     * Create/refresh paperless tags for all betreute Personen (admin).
     *
     * @throws Forbidden
     * @throws Error
     */
    public function syncAllTags(): stdClass
    {
        if (!$this->user->isAdmin()) {
            throw new Forbidden();
        }

        $count = 0;
        $errors = [];

        $collection = $this->entityManager->getRDBRepository('Betreuter')->find();

        foreach ($collection as $betreuter) {
            try {
                $this->tagSync->sync($betreuter);
                $count++;
            } catch (Error $e) {
                $errors[] = $betreuter->get('name') . ': ' . $e->getMessage();
            }
        }

        return (object) ['count' => $count, 'errors' => $errors];
    }

    /**
     * @throws Forbidden
     */
    private function checkAccess(): void
    {
        if (!$this->acl->checkScope(self::SCOPE) || !$this->acl->checkScope('Betreuter', Acl\Table::ACTION_READ)) {
            throw new Forbidden('Kein Zugriff auf den Posteingang.');
        }
    }

    /**
     * paperless tag id → readable betreute Personen.
     *
     * @param int[] $tagIds
     * @return array<int, Entity>
     */
    private function getPersonMap(array $tagIds): array
    {
        $tagIds = array_values(array_unique(array_filter($tagIds)));

        if (!$tagIds) {
            return [];
        }

        $map = [];
        $collection = $this->entityManager->getRDBRepository('Betreuter')
            ->where(['paperlessTagId' => $tagIds])
            ->find();

        foreach ($collection as $entity) {
            if ($this->acl->checkEntityRead($entity)) {
                $map[(int) $entity->get('paperlessTagId')] = $entity;
            }
        }

        return $map;
    }

    /**
     * @param int[] $tagIds
     * @param array<int, Entity> $personMap
     * @return array<int, array{id: string, name: string, aktenzeichen: ?string}>
     */
    private function pickPersons(array $tagIds, array $personMap): array
    {
        $out = [];

        foreach (array_unique($tagIds) as $tagId) {
            if (isset($personMap[$tagId])) {
                $e = $personMap[$tagId];
                $out[] = ['id' => $e->getId(), 'name' => $e->get('name'), 'aktenzeichen' => $e->get('aktenzeichen')];
            }
        }

        return $out;
    }
}
