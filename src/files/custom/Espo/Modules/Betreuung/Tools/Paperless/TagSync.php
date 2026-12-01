<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Paperless;

use Espo\Core\Exceptions\Error;
use Espo\ORM\Entity;
use Espo\Modules\Betreuung\Tools\Adressbuch\EigeneNamen;
use Espo\ORM\EntityManager;

/**
 * Keeps one paperless-ngx tag per betreute Person. The tag carries a matching
 * rule (Aktenzeichen or name), so paperless suggests – or assigns on intake –
 * the right person by itself.
 */
class TagSync
{
    private const MATCH_REGEX = 4;

    public function __construct(
        private Client $client,
        private EntityManager $entityManager,
        private EigeneNamen $eigeneNamen,
    ) {}

    /**
     * Returns the paperless tag id, creating or updating the tag as needed.
     *
     * @throws Error
     */
    public function sync(Entity $betreuter): ?int
    {
        if (!$this->client->isEnabled()) {
            return null;
        }

        $data = [
            'name' => $this->buildName($betreuter),
            'matching_algorithm' => self::MATCH_REGEX,
            'match' => $this->buildMatch($betreuter),
            'is_insensitive' => true,
        ];

        if ($data['match'] === '') {
            $data['matching_algorithm'] = 0;
        }

        $tagId = $betreuter->get('paperlessTagId');

        if ($tagId) {
            try {
                $data['name'] = $this->freierName($data['name'], (int) $tagId);
                $this->client->json('PATCH', "tags/$tagId/", [], $data);

                return (int) $tagId;
            } catch (Error $e) {
                if (!str_contains($e->getMessage(), 'nicht gefunden')) {
                    throw $e;
                }
                // Tag was deleted in paperless: fall through and recreate.
            }
        }

        $existing = $this->client->json('GET', 'tags/', ['name__iexact' => $data['name'], 'page_size' => 1]);
        $tag = $existing['results'][0] ?? null;

        // Gleichnamiger Tag einer anderen Person (gleicher Name, kein Aktenzeichen): nie übernehmen,
        // sonst sähen beide Personen die Schriftstücke der jeweils anderen.
        if ($tag && $this->vergeben((int) $tag['id'], $betreuter)) {
            $tag = null;
            $data['name'] = $this->freierName($data['name']);
        }

        if ($tag) {
            $this->client->json('PATCH', "tags/{$tag['id']}/", [], $data);
        } else {
            // owner null: visible to every paperless user
            $tag = $this->client->json('POST', 'tags/', [], $data + ['color' => '#4a7ab5', 'owner' => null]);
        }

        $tagId = (int) $tag['id'];

        $betreuter->set('paperlessTagId', $tagId);
        $this->entityManager->saveEntity($betreuter, ['skipHooks' => true, 'silent' => true]);

        return $tagId;
    }

    /**
     * Personen neu abgleichen, deren Name in einem dieser Namen vorkommt (Büro-Namen geändert: Erkennung
     * nur noch über Aktenzeichen bzw. wieder auch über den Namen).
     *
     * @param string[] $namen
     * @throws Error
     */
    public function fuerNamen(array $namen): void
    {
        $this->eigeneNamen->neuLaden();
        $namen = array_filter(array_map([EigeneNamen::class, 'normal'], $namen));

        if (!$namen) {
            return;
        }

        foreach ($this->entityManager->getRDBRepository('Betreuter')->find() as $betreuter) {
            $vor = EigeneNamen::normal((string) $betreuter->get('firstName'));
            $nach = EigeneNamen::normal((string) $betreuter->get('lastName'));

            foreach ($namen as $name) {
                if ($vor !== '' && $nach !== '' && (str_contains($name, "$vor $nach") || str_contains($name, "$nach, $vor"))) {
                    $this->sync($betreuter);

                    break;
                }
            }
        }
    }

    private function vergeben(int $tagId, Entity $betreuter): bool
    {
        return (bool) $this->entityManager->getRDBRepository('Betreuter')
            ->where(['paperlessTagId' => $tagId, 'id!=' => $betreuter->getId()])
            ->findOne();
    }

    /**
     * paperless verlangt eindeutige Tag-Namen: bei Gleichnamigen eine Nummer anhängen.
     */
    private function freierName(string $name, ?int $eigeneId = null): string
    {
        for ($i = 1; ; $i++) {
            $kandidat = $i === 1 ? $name : mb_substr($name, 0, 120) . " ($i)";
            $treffer = $this->client->json('GET', 'tags/', ['name__iexact' => $kandidat, 'page_size' => 1])['results'][0] ?? null;

            if (!$treffer || (int) $treffer['id'] === $eigeneId) {
                return $kandidat;
            }
        }
    }

    private function buildName(Entity $betreuter): string
    {
        $name = trim(($betreuter->get('lastName') ?? '') . ', ' . ($betreuter->get('firstName') ?? ''), ', ');
        $az = trim((string) $betreuter->get('aktenzeichen'));

        $name = $name !== '' ? $name : (string) $betreuter->get('name');

        return mb_substr($az !== '' ? "$name ($az)" : $name, 0, 128);
    }

    private function buildMatch(Entity $betreuter): string
    {
        $first = trim((string) $betreuter->get('firstName'));
        $last = trim((string) $betreuter->get('lastName'));
        $az = trim((string) $betreuter->get('aktenzeichen'));

        $parts = [];

        if ($az !== '') {
            // Aktenzeichen: tolerate different spacing ("XVII 123/26", "XVII123/26")
            $parts[] = preg_replace('/\\\\ /', '\\s*', $this->escape($az));
        }

        // Heißt die Person wie der Betreuer (Anschrift „z. Hd. …“ in jedem Brief): nur über das Aktenzeichen
        if ($first !== '' && $last !== '' && !$this->eigeneNamen->betrifft($first, $last)) {
            $parts[] = $this->escape($first) . '\\s+' . $this->escape($last);
            $parts[] = $this->escape($last) . ',\\s*' . $this->escape($first);
        }

        if (!$parts) {
            return '';
        }

        // Whole words only: "Erika Muster" must not match "Erika Mustermann".
        return '(?<!\\w)(?:' . implode('|', $parts) . ')(?!\\w)';
    }

    /**
     * Escapes for Python's re module (paperless evaluates the rule with Python).
     */
    private function escape(string $value): string
    {
        return preg_replace('/([\\\\.^$|?*+()\\[\\]{}\\/ ])/', '\\\\$1', $value);
    }
}
