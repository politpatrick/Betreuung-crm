<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Posteingang;

use Espo\Core\Acl;
use Espo\Core\DataManager;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Metadata;
use Espo\Entities\User;
use Espo\Modules\Betreuung\Tools\Fristen\FristRechner;
use Espo\Modules\Betreuung\Tools\Fristen\WebhookService;
use Espo\Modules\Betreuung\Tools\Paperless\Client;
use Espo\Modules\Betreuung\Tools\Paperless\KorrespondentSync;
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

    /** Tag an Dokumenten, die EspoCRM selbst in paperless abgelegt hat (nicht Posteingang, keine Frist). */
    public const ABLAGE_TAG = 'EspoCRM-Ablage';

    /** paperless-Feld am Dokument mit der EspoCRM-ID des Vorgangs. */
    private const VORGANG_FIELD = 'EspoCRM-Vorgang';

    public function __construct(
        private Client $client,
        private TagSync $tagSync,
        private EntityManager $entityManager,
        private Acl $acl,
        private User $user,
        private WebhookService $webhookService,
        private FristRechner $fristRechner,
        private DokumentDatum $dokumentDatum,
        private Metadata $metadata,
        private DataManager $dataManager,
        private KorrespondentSync $korrespondenten,
    ) {}

    /**
     * @throws Forbidden
     * @throws Error
     */
    public function getList(): stdClass
    {
        $this->checkAccess();

        $ablage = $this->client->tagId(self::ABLAGE_TAG);
        $data = $this->client->json('GET', 'documents/', array_filter([
            'tags__id__none' => $ablage,
            'is_in_inbox' => 'true',
            'ordering' => 'added',
            'page_size' => 100,
            'fields' => self::LIST_FIELDS,
        ]));

        $list = $data['results'] ?? [];
        $allTagIds = array_merge([], ...array_map(fn ($d) => $d['tags'] ?? [], $list));
        $personMap = $this->getPersonMap($allTagIds);
        $anyPersonMap = $this->getPersonMap($allTagIds, false);

        // Hide inbox documents already tagged for persons this user may not see.
        $list = array_values(array_filter($list, function ($doc) use ($personMap, $anyPersonMap) {
            $tags = $doc['tags'] ?? [];

            return array_intersect_key($personMap, array_flip($tags))
                || !array_intersect_key($anyPersonMap, array_flip($tags));
        }));

        $fristen = $this->getAutoFristen(array_column($list, 'id'));

        foreach ($list as &$doc) {
            $doc['betreute'] = $this->pickPersons($doc['tags'] ?? [], $personMap);
            $doc['frist'] = $fristen[$doc['id']] ?? null;
        }

        return (object) [
            'total' => count($list),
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
        $this->assertTagsAccess($doc['tags'] ?? []);
        $suggestions = $this->client->json('GET', "documents/$id/suggestions/");

        $tagIds = array_unique(array_merge($doc['tags'] ?? [], $suggestions['tags'] ?? []));
        $persons = $this->pickPersons($tagIds, $this->getPersonMap($tagIds));

        $content = trim(preg_replace('/\s+/u', ' ', (string) ($doc['content'] ?? '')));
        unset($doc['content']);

        $erkannt = $this->dokumentDatum->find($content);
        $paperlessDatum = !empty($doc['created']) ? substr((string) $doc['created'], 0, 10) : null;

        return (object) [
            'document' => $doc,
            'excerpt' => mb_substr($content, 0, 600),
            'betreute' => $persons,
            'correspondentId' => $this->wert($this->korrespondenten->eintragFuer(
                $doc['correspondent'] ?? ($suggestions['correspondents'][0] ?? null)
            )),
            'documentTypeId' => $doc['document_type'] ?? ($suggestions['document_types'][0] ?? null),
            'dates' => $suggestions['dates'] ?? [],
            'dokumentDatum' => $erkannt ?? $paperlessDatum,
            'datumErkannt' => $erkannt !== null,
            // Gleiche Berechnung wie beim automatischen Webhook (§ 37 SGB X, §§ 84, 64 SGG).
            'fristVorschlaege' => array_map(
                fn (string $d) => ['datum' => $d] + $this->fristRechner->widerspruchsfrist($d),
                array_values(array_unique(array_filter(array_merge(
                    [$erkannt],
                    $suggestions['dates'] ?? [],
                    [$paperlessDatum]
                ))))
            ),
            'autoFrist' => $this->autoFristData($id),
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
        $adressbuch = [];

        // Absender: Institutionen/Einheiten und Privatpersonen; Ansprechpartner wählt man separat.
        if ($this->acl->checkScope('Account', Acl\Table::ACTION_READ)) {
            $namen = [];
            $institutionen = iterator_to_array($this->entityManager->getRDBRepository('Account')->order('name')->find());

            foreach ($institutionen as $e) {
                $namen[$e->getId()] = $e->get('name');
            }

            foreach ($institutionen as $e) {
                $oben = $namen[$e->get('uebergeordnetId')] ?? null;
                $adressbuch[] = ['id' => 'Account:' . $e->getId(), 'name' => $oben ? "$oben – " . $e->get('name') : $e->get('name'),
                    'gruppe' => 'Institutionen'];
            }

            usort($adressbuch, fn ($a, $b) => strcoll($a['name'], $b['name']));
        }

        if ($this->acl->checkScope('Contact', Acl\Table::ACTION_READ)) {
            foreach ($this->entityManager->getRDBRepository('Contact')->where(['accountId' => null])->order('lastName')->find() as $e) {
                $adressbuch[] = ['id' => 'Contact:' . $e->getId(), 'name' => $e->get('name'), 'gruppe' => 'Privatpersonen'];
            }
        }

        return (object) [
            'correspondents' => $adressbuch,
            'documentTypes' => array_map($map, $this->client->all('document_types/', ['ordering' => 'name'])),
        ];
    }

    /**
     * Neuer Absender oder Dokumenttyp in paperless. Gibt es den Namen schon, wird der vorhandene geliefert.
     *
     * @return array{id: int, name: string}
     * @throws BadRequest
     * @throws Forbidden
     * @throws Error
     */
    public function createOption(string $art, string $name, string $typ = 'Account', ?string $accountId = null): array
    {
        $this->checkAccess();

        if ($art === 'ansprechpartner') {
            return $this->neuerAnsprechpartner(mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 128), (string) $accountId);
        }

        $path = ['correspondent' => 'correspondents/', 'documentType' => 'document_types/'][$art] ?? null;
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 128);

        if (!$path || $name === '') {
            throw new BadRequest('Bitte einen Namen angeben.');
        }

        if ($art === 'correspondent') {
            return $this->neuerAdressbuchEintrag(in_array($typ, KorrespondentSync::TYPEN, true) ? $typ : 'Account', $name);
        }

        $existing = $this->client->json('GET', $path, ['name__iexact' => $name, 'fields' => 'id,name']);
        // Automatische Zuordnung: paperless lernt aus den zugeordneten Dokumenten.
        $item = ($existing['results'] ?? [])[0]
            ?? $this->client->json('POST', $path, [], ['name' => $name, 'matching_algorithm' => 6]);

        return ['id' => (int) $item['id'], 'name' => (string) $item['name']];
    }

    /**
     * Neuer Auswahlwert für Vorgangsart oder Fristart, gilt für alle im Büro. Ergänzen dürfen alle mit
     * Posteingang; Umbenennen und Löschen bleibt dem Entity Manager vorbehalten.
     *
     * @param 'vorgangsart'|'fristart' $feld
     * @return string[] alle Werte des Felds
     * @throws BadRequest
     * @throws Forbidden
     */
    public function addAuswahlwert(string $feld, string $name): array
    {
        $this->checkAccess();

        $scope = ['vorgangsart' => 'Case', 'fristart' => 'Task'][$feld] ?? null;
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 100);

        if (!$scope || $name === '') {
            throw new BadRequest('Bitte einen Namen angeben.');
        }

        $options = $this->metadata->get(['entityDefs', $scope, 'fields', $feld, 'options']) ?? [''];

        foreach ($options as $option) {
            if (mb_strtolower($option) === mb_strtolower($name)) {
                return $options;
            }
        }

        // Neue Arten vor „Sonstiges“, sonst ans Ende.
        $pos = array_search('Sonstiges', $options, true);
        array_splice($options, $pos === false ? count($options) : $pos, 0, [$name]);

        $this->metadata->set('entityDefs', $scope, ['fields' => [$feld => ['options' => $options]]]);
        $this->metadata->save();
        $this->dataManager->clearCache();
        $this->dataManager->updateCacheTimestamp();

        return $options;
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
        $absender = $this->beteiligter((string) ($data->correspondentId ?? ''));

        if (!$absender) {
            throw new BadRequest('Bitte einen Absender aus dem Adressbuch wählen.');
        }

        $empfaenger = ($data->empfaenger ?? 'ich') === 'betreuter' ? $betreuter : $this->user;
        $ansprechpartner = !empty($data->ansprechpartnerId)
            ? $this->entityManager->getEntityById('Contact', (string) $data->ansprechpartnerId) : null;

        if ($ansprechpartner && !$this->acl->checkEntityRead($ansprechpartner)) {
            $ansprechpartner = null;
        }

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

        $doc = $this->client->json('GET', "documents/$id/", ['fields' => 'id,title,tags,custom_fields']);
        $this->assertTagsAccess($doc['tags'] ?? []);
        $inboxTagIds = $this->getInboxTagIds();

        $tags = array_values(array_unique(array_merge(
            array_diff($doc['tags'] ?? [], $inboxTagIds),
            [(int) $personTagId]
        )));

        $patch = ['tags' => $tags];
        $title = trim((string) ($data->title ?? ''));

        if ($title !== '') {
            $patch['title'] = mb_substr($title, 0, 128);
        }

        $patch['correspondent'] = $absender->get('paperlessKorrespondentId') ?: $this->korrespondenten->sync($absender);

        if (property_exists($data, 'documentTypeId')) {
            $patch['document_type'] = $data->documentTypeId ? (int) $data->documentTypeId : null;
        }

        if (!empty($data->created)) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data->created)) {
                throw new BadRequest('Bitte ein gültiges Dokumentdatum angeben.');
            }

            $patch['created'] = $data->created;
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
                // Institution und Ansprechpartner am Vorgang: Grundlage für spätere Vorgangsvorschläge
                'accountId' => $absender->getEntityType() === 'Account' ? $absender->getId() : null,
                'contactsIds' => $ansprechpartner ? [$ansprechpartner->getId()] : [],
            ]);
        } elseif (($vorgang->mode ?? 'none') === 'existing' && !empty($vorgang->id)) {
            $case = $this->entityManager->getEntityById('Case', (string) $vorgang->id);

            if (!$case || !$this->acl->checkEntityRead($case)) {
                throw new Forbidden('Kein Zugriff auf diesen Vorgang.');
            }

            if ($case->get('betreuterId') !== $betreuter->getId()) {
                throw new BadRequest('Der Vorgang gehört nicht zu dieser betreuten Person.');
            }
        }

        $result->caseId = $case?->getId();

        if ($case) {
            // Schriftstück am Vorgang ablegen (Panel „Schriftstücke“ am Vorgang).
            $fieldId = $this->getVorgangFieldId();
            $customFields = array_values(array_filter(
                $doc['custom_fields'] ?? [],
                fn ($cf) => (int) $cf['field'] !== $fieldId
            ));
            $customFields[] = ['field' => $fieldId, 'value' => $case->getId()];

            $this->client->json('PATCH', "documents/$id/", [], ['custom_fields' => $customFields]);
        }

        // 3. EspoCRM: Frist als Aufgabe (optional). Eine beim Einlesen automatisch
        //    angelegte Frist wird übernommen statt doppelt angelegt.
        $autoTask = $this->getOpenAutoTask($id);

        if (!empty($task->enabled)) {
            $date = (string) ($task->date ?? '');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new BadRequest('Bitte ein gültiges Fristdatum angeben.');
            }

            $values = [
                'name' => mb_substr(trim((string) ($task->name ?? '')) ?: "Frist: $title", 0, 255),
                'dateEndDate' => $date,
                'fristart' => $task->fristart ?? null,
                'parentType' => $case ? 'Case' : 'Betreuter',
                'parentId' => $case ? $case->getId() : $betreuter->getId(),
                'assignedUserId' => $this->user->getId(),
                'teamsIds' => $teamsIds,
            ];

            if ($autoTask) {
                if ($autoTask->get('dateStartDate') && $autoTask->get('dateStartDate') > $date) {
                    $values['dateStartDate'] = $date; // Vorfrist darf nicht nach dem Fristende liegen
                }

                $autoTask->set($values + [
                    'description' => $autoTask->get('description') . "\n\nIm Posteingang geprüft von "
                        . $this->user->get('name') . ' am ' . date('d.m.Y') . '.',
                ]);
                $this->entityManager->saveEntity($autoTask);
                $result->taskId = $autoTask->getId();
            } else {
                $taskEntity = $this->entityManager->createEntity('Task', $values + [
                    'status' => 'Not Started',
                    'paperlessDokumentId' => $id,
                    'description' => "Schriftstück: $title\n$docUrl",
                ]);

                $result->taskId = $taskEntity->getId();
            }
        } elseif ($autoTask) {
            // Bewusst „keine Frist“ gewählt: automatische Frist nachvollziehbar abbrechen.
            $autoTask->set([
                'status' => 'Canceled',
                'parentType' => 'Betreuter',
                'parentId' => $betreuter->getId(),
                'teamsIds' => $teamsIds,
                'description' => $autoTask->get('description') . "\n\nIm Posteingang als nicht fristrelevant "
                    . 'markiert von ' . $this->user->get('name') . ' am ' . date('d.m.Y') . '.',
            ]);
            $this->entityManager->saveEntity($autoTask);
            $result->canceledTaskId = $autoTask->getId();
        }

        // 4. Verlauf der Person.
        $post = "Schriftstück zugeordnet: **$title**\n$docUrl";

        if ($case) {
            $post .= "\nVorgang: " . $case->get('name');
        }

        if (!empty($task->enabled)) {
            $post .= "\nFrist: " . date('d.m.Y', strtotime((string) $task->date));
        } elseif ($autoTask) {
            $post .= "\nAutomatisch berechnete Widerspruchsfrist verworfen (nicht fristrelevant).";
        }

        $this->entityManager->createEntity('Note', [
            'type' => 'Post',
            'parentType' => 'Betreuter',
            'parentId' => $betreuter->getId(),
            'post' => $post,
            'createdById' => $this->user->getId(),
        ]);

        if ($case) {
            $this->entityManager->createEntity('Note', [
                'type' => 'Post',
                'parentType' => 'Case',
                'parentId' => $case->getId(),
                'post' => "Schriftstück zugeordnet: **$title**\n$docUrl",
                'createdById' => $this->user->getId(),
            ]);
        }

        // 5. Dokument in EspoCRM (Datei bleibt in paperless).
        $dokument = $this->entityManager->getRDBRepository('Document')->where(['paperlessId' => $id])->findOne()
            ?? $this->entityManager->getNewEntity('Document');
        $dokument->set([
            'name' => $title,
            'status' => 'Active',
            'paperlessId' => $id,
            'betreuteIds' => [$betreuter->getId()],
            'vorgangId' => $case?->getId(),
            'richtung' => 'Eingang',
            'absenderType' => $absender->getEntityType(),
            'absenderId' => $absender->getId(),
            'empfaengerType' => $empfaenger->getEntityType(),
            'empfaengerId' => $empfaenger->getId(),
            'ansprechpartnerId' => $ansprechpartner?->getId(),
            'dokumentDatum' => $patch['created'] ?? null,
            'assignedUserId' => $this->user->getId(),
            'teamsIds' => $teamsIds,
            'description' => $docUrl,
        ]);
        $this->entityManager->saveEntity($dokument);
        $result->documentId = $dokument->getId();

        return $result;
    }

    /**
     * Neuer Kontakt bei einer Institution (Ansprechpartner/in). Bekommt keinen eigenen Korrespondenten.
     *
     * @return array{id: string, name: string}
     * @throws BadRequest
     * @throws Forbidden
     */
    private function neuerAnsprechpartner(string $name, string $accountId): array
    {
        $institution = $accountId !== '' ? $this->entityManager->getEntityById('Account', $accountId) : null;

        if ($name === '' || !$institution || !$this->acl->checkEntityRead($institution)) {
            throw new BadRequest('Bitte Name und Institution angeben.');
        }

        if (!$this->acl->checkScope('Contact', Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, Kontakte anzulegen.');
        }

        $teile = preg_split('/\s+/u', $name);
        $nachname = array_pop($teile);
        $kontakt = $this->entityManager->createEntity('Contact', [
            'firstName' => implode(' ', $teile) ?: null,
            'lastName' => $nachname,
            'accountId' => $institution->getId(),
            'rolle' => 'Sachbearbeiter/in',
            'assignedUserId' => $this->user->getId(),
        ]);

        return ['id' => $kontakt->getId(), 'name' => (string) $kontakt->get('name')];
    }

    /**
     * Vorgangsvorschlag für ein Schreiben: 1. Vorgang, dem zuletzt Post von diesem Absender (oder seiner
     * Organisation) für diese Person zugeordnet wurde; 2. offener Vorgang der Person mit dieser Institution;
     * 3. offener Vorgang, in dem der Ansprechpartner Kontakt ist.
     *
     * @return ?array{id: string, name: string, grund: string}
     * @throws Forbidden
     */
    public function vorgangVorschlag(string $betreuterId, string $absender, ?string $ansprechpartnerId): ?array
    {
        $this->checkAccess();

        $person = $this->entityManager->getEntityById('Betreuter', $betreuterId);
        $abs = $this->beteiligter($absender);

        if (!$person || !$this->acl->checkEntityRead($person) || !$abs) {
            return null;
        }

        $familie = $abs->getEntityType() === 'Account' ? $this->organisation($abs) : [];
        $offen = ['betreuterId' => $person->getId(), 'status!=' => ['Closed', 'Rejected', 'Duplicate']];
        $vorschlag = fn (?Entity $case, string $grund) => $case && $this->acl->checkEntityRead($case)
            ? ['id' => $case->getId(), 'name' => (string) $case->get('name'), 'grund' => $grund] : null;

        // 1. zuletzt zugeordnete Post dieses Absenders
        $dokumente = $this->entityManager->getRDBRepository('Document')
            ->distinct()
            ->join('betreute')
            ->where([
                'betreute.id' => $person->getId(),
                'vorgangId!=' => null,
                'absenderType' => $abs->getEntityType(),
                'absenderId' => $familie ?: [$abs->getId()],
            ])
            ->order('createdAt', 'DESC')
            ->limit(0, 1)
            ->find();

        foreach ($dokumente as $d) {
            $treffer = $vorschlag($this->entityManager->getEntityById('Case', $d->get('vorgangId')), 'zuletzt Post von diesem Absender');

            if ($treffer) {
                return $treffer;
            }
        }

        // 2. offener Vorgang mit dieser Institution
        if ($familie) {
            $treffer = $vorschlag($this->entityManager->getRDBRepository('Case')
                ->where($offen + ['accountId' => $familie])->order('createdAt', 'DESC')->findOne(), 'Vorgang mit dieser Institution');

            if ($treffer) {
                return $treffer;
            }
        }

        // 3. offener Vorgang mit diesem Ansprechpartner
        if ($ansprechpartnerId) {
            $treffer = $vorschlag($this->entityManager->getRDBRepository('Case')
                ->distinct()->join('contacts')
                ->where($offen + ['contacts.id' => $ansprechpartnerId])->order('createdAt', 'DESC')->findOne(), 'Vorgang mit diesem Ansprechpartner');

            if ($treffer) {
                return $treffer;
            }
        }

        return null;
    }

    /**
     * Institution mit übergeordneter Organisation und allen Einheiten (eine Ebene darunter).
     *
     * @return string[]
     */
    private function organisation(Entity $account): array
    {
        $wurzel = $account->get('uebergeordnetId') ?: $account->getId();
        $ids = [$wurzel];

        foreach ($this->entityManager->getRDBRepository('Account')->select(['id'])->where(['uebergeordnetId' => $wurzel])->find() as $e) {
            $ids[] = $e->getId();
        }

        return array_values(array_unique(array_merge($ids, [$account->getId()])));
    }

    /**
     * „Typ:id“ aus dem Formular → lesbarer Eintrag des Adressbuchs.
     */
    private function beteiligter(string $wert): ?Entity
    {
        [$typ, $id] = array_pad(explode(':', $wert, 2), 2, '');

        if (!in_array($typ, KorrespondentSync::TYPEN, true) || $id === '') {
            return null;
        }

        $e = $this->entityManager->getEntityById($typ, $id);

        return $e && $this->acl->checkEntityRead($e) ? $e : null;
    }

    private function wert(?Entity $e): ?string
    {
        return $e ? $e->getEntityType() . ':' . $e->getId() : null;
    }

    /**
     * Neue Institution bzw. neuer Kontakt aus dem Posteingang (gleichnamige werden wiederverwendet).
     *
     * @return array{id: string, name: string, gruppe: string}
     * @throws Forbidden
     * @throws Error
     */
    private function neuerAdressbuchEintrag(string $typ, string $name): array
    {
        if (!$this->acl->checkScope($typ, Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, Einträge im Adressbuch anzulegen.');
        }

        $gruppe = $typ === 'Account' ? 'Institutionen' : 'Privatpersonen';

        if ($typ === 'Account') {
            $e = $this->entityManager->getRDBRepository('Account')->where(['name' => $name])->findOne()
                ?? $this->entityManager->createEntity('Account', ['name' => $name, 'assignedUserId' => $this->user->getId()]);
        } else {
            $teile = preg_split('/\s+/u', $name);
            $nachname = array_pop($teile);
            $e = $this->entityManager->createEntity('Contact', [
                'firstName' => implode(' ', $teile) ?: null,
                'lastName' => $nachname,
                'assignedUserId' => $this->user->getId(),
            ]);
        }

        if (!$e->get('paperlessKorrespondentId')) {
            $this->korrespondenten->sync($e);
        }

        return ['id' => "$typ:" . $e->getId(), 'name' => (string) $e->get('name'), 'gruppe' => $gruppe];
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

        $adressbuch = $this->korrespondenten->abgleichen();

        return (object) ['count' => $count, 'errors' => array_merge($errors, $adressbuch['fehler']), 'adressbuch' => $adressbuch];
    }

    private function getOpenAutoTask(int $docId): ?Entity
    {
        $task = $this->webhookService->findTask($docId);

        return $task && !in_array($task->get('status'), ['Completed', 'Canceled'], true) ? $task : null;
    }

    /**
     * @return ?array{id: string, name: string, dateEndDate: ?string, dateStartDate: ?string, fristart: ?string}
     */
    private function autoFristData(int $docId): ?array
    {
        $task = $this->getOpenAutoTask($docId);

        return $task ? [
            'id' => $task->getId(),
            'name' => $task->get('name'),
            'dateEndDate' => $task->get('dateEndDate'),
            'dateStartDate' => $task->get('dateStartDate'),
            'fristart' => $task->get('fristart'),
        ] : null;
    }

    /**
     * @param int[] $docIds
     * @return array<int, string> docId → Fristende
     */
    private function getAutoFristen(array $docIds): array
    {
        if (!$docIds) {
            return [];
        }

        $map = [];
        $tasks = $this->entityManager->getRDBRepository('Task')
            ->where([
                'paperlessDokumentId' => $docIds,
                'fristart' => WebhookService::FRISTART,
                'status!=' => ['Completed', 'Canceled'],
            ])
            ->find();

        foreach ($tasks as $t) {
            $map[(int) $t->get('paperlessDokumentId')] = $t->get('dateEndDate');
        }

        return $map;
    }

    /**
     * Schriftstücke einer betreuten Person (paperless-Dokumente mit ihrem Tag).
     *
     * @throws Forbidden
     * @throws NotFound
     * @throws Error
     */
    public function getPersonDocuments(string $betreuterId, string $search, int $page): stdClass
    {
        $betreuter = $this->getReadable('Betreuter', $betreuterId);

        if (!$this->client->isEnabled()) {
            return (object) ['enabled' => false, 'list' => [], 'total' => 0];
        }

        $tagId = $betreuter->get('paperlessTagId');

        if (!$tagId) {
            return (object) ['enabled' => true, 'noTag' => true, 'list' => [], 'total' => 0];
        }

        return $this->listDocuments(['tags__id__all' => $tagId], $search, $page);
    }

    /**
     * Schriftstücke eines Vorgangs (paperless-Feld „EspoCRM-Vorgang“).
     *
     * @throws Forbidden
     * @throws NotFound
     * @throws Error
     */
    public function getCaseDocuments(string $caseId, string $search, int $page): stdClass
    {
        $case = $this->getReadable('Case', $caseId);

        if (!$this->client->isEnabled()) {
            return (object) ['enabled' => false, 'list' => [], 'total' => 0];
        }

        $fieldId = $this->getVorgangFieldId(false);

        if (!$fieldId) {
            return (object) ['enabled' => true, 'list' => [], 'total' => 0]; // noch nie etwas zugeordnet
        }

        $query = json_encode([$fieldId, 'exact', $case->getId()]);

        return $this->listDocuments(['custom_field_query' => $query], $search, $page);
    }

    /**
     * @throws Forbidden
     * @throws NotFound
     */
    private function getReadable(string $entityType, string $id): Entity
    {
        $entity = $this->entityManager->getEntityById($entityType, $id);

        if (!$entity) {
            throw new NotFound();
        }

        if (!$this->acl->checkEntityRead($entity)) {
            throw new Forbidden();
        }

        return $entity;
    }

    /**
     * @param array<string, scalar> $filter
     * @throws Error
     */
    private function listDocuments(array $filter, string $search, int $page): stdClass
    {
        $pageSize = 20;
        $query = $filter + [
            'ordering' => '-created',
            'page_size' => $pageSize,
            'page' => max(1, $page),
            'fields' => self::LIST_FIELDS,
        ];

        $search = trim($search);

        if ($search !== '') {
            $query['text'] = mb_substr($search, 0, 200);
        }

        try {
            $data = $this->client->json('GET', 'documents/', $query);
        } catch (Error $e) {
            if ($page > 1 && str_contains($e->getMessage(), 'nicht gefunden')) {
                $data = ['count' => 0, 'results' => []]; // page beyond the end
            } else {
                throw $e;
            }
        }

        $correspondents = array_column($this->client->all('correspondents/'), 'name', 'id');
        $documentTypes = array_column($this->client->all('document_types/'), 'name', 'id');
        $inboxTagIds = $this->getInboxTagIds();

        $list = array_map(fn (array $d) => [
            'id' => $d['id'],
            'title' => $d['title'],
            'created' => $d['created'],
            'pageCount' => $d['page_count'] ?? null,
            'correspondent' => $correspondents[$d['correspondent'] ?? 0] ?? null,
            'documentType' => $documentTypes[$d['document_type'] ?? 0] ?? null,
            'inInbox' => (bool) array_intersect($d['tags'] ?? [], $inboxTagIds),
        ], $data['results'] ?? []);

        return (object) [
            'enabled' => true,
            'total' => $data['count'] ?? count($list),
            'page' => max(1, $page),
            'pageSize' => $pageSize,
            'list' => $list,
            'paperlessUrl' => $this->client->getPublicUrl(),
        ];
    }

    /**
     * For the preview: allowed if the document belongs to a person the user may read,
     * or lies unassigned in the Posteingang and the user may use the Posteingang.
     *
     * @throws Forbidden
     * @throws Error
     */
    public function assertDocumentAccess(int $id): void
    {
        $doc = $this->client->json('GET', "documents/$id/", ['fields' => 'id,tags']);

        $this->assertTagsAccess($doc['tags'] ?? []);
    }

    /**
     * @param int[] $tags
     * @throws Forbidden
     * @throws Error
     */
    private function assertTagsAccess(array $tags): void
    {
        if ($this->getPersonMap($tags)) {
            return;
        }

        $belongsToSomeoneElse = (bool) $this->getPersonMap($tags, false);
        $inInbox = (bool) array_intersect($tags, $this->getInboxTagIds());

        if (!$belongsToSomeoneElse && $inInbox && $this->acl->checkScope(self::SCOPE)) {
            return;
        }

        throw new Forbidden('Kein Zugriff auf dieses Schriftstück.');
    }

    private ?int $vorgangFieldId = null;

    /**
     * Id des paperless-Felds „EspoCRM-Vorgang“ (wird bei Bedarf angelegt).
     *
     * @throws Error
     */
    public function vorgangFeldId(): int
    {
        return $this->getVorgangFieldId();
    }

    /**
     * @return ($create is true ? int : ?int)
     * @throws Error
     */
    private function getVorgangFieldId(bool $create = true): ?int
    {
        if ($this->vorgangFieldId) {
            return $this->vorgangFieldId;
        }

        $found = $this->client->json('GET', 'custom_fields/', ['name__iexact' => self::VORGANG_FIELD]);
        $field = ($found['results'] ?? [])[0] ?? null;

        if (!$field && $create) {
            $field = $this->client->json('POST', 'custom_fields/', [], ['name' => self::VORGANG_FIELD, 'data_type' => 'string']);
        }

        return $this->vorgangFieldId = $field ? (int) $field['id'] : null;
    }

    /** @var ?int[] */
    private ?array $inboxTagIds = null;

    /**
     * @return int[]
     * @throws Error
     */
    private function getInboxTagIds(): array
    {
        return $this->inboxTagIds ??= array_map('intval', array_column(
            array_filter($this->client->all('tags/'), fn ($t) => !empty($t['is_inbox_tag'])),
            'id'
        ));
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
    private function getPersonMap(array $tagIds, bool $onlyReadable = true): array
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
            if (!$onlyReadable || $this->acl->checkEntityRead($entity)) {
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
