<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Paperless;

use Espo\Core\Exceptions\Error;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Das Adressbuch ist die Liste der Absender und Empfänger. In paperless-ngx hat jede Institution bzw.
 * Organisationseinheit und jede Privatperson (Kontakt ohne Institution) einen Korrespondenten.
 * Ansprechpartner (Kontakte einer Institution) laufen über ihre Institution. EspoCRM führt die Liste,
 * paperless lernt die Zuordnung aus den zugeordneten Dokumenten (automatische Zuordnung).
 */
class KorrespondentSync
{
    public const TYPEN = ['Account', 'Contact'];
    private const MATCH_AUTO = 6;

    public function __construct(
        private Client $client,
        private EntityManager $entityManager,
    ) {}

    /**
     * Korrespondent für eine Institution oder einen Kontakt anlegen bzw. umbenennen.
     *
     * @throws Error
     */
    public function sync(Entity $eintrag): ?int
    {
        if (!$this->client->isEnabled()) {
            return null;
        }

        if ($this->istAnsprechpartner($eintrag)) {
            return $this->ueberInstitution($eintrag);
        }

        $name = $this->name($eintrag);
        $id = $eintrag->get('paperlessKorrespondentId');

        if ($id) {
            try {
                $vorhanden = $this->client->json('GET', "correspondents/$id/");

                if ($vorhanden['name'] !== $name) {
                    $this->client->json('PATCH', "correspondents/$id/", [], ['name' => $this->freierName($name, (int) $id)]);
                }

                return (int) $id;
            } catch (Error $e) {
                if (!str_contains($e->getMessage(), 'nicht gefunden')) {
                    throw $e;
                }
                // in paperless gelöscht: neu anlegen
            }
        }

        $gleich = $this->client->json('GET', 'correspondents/', ['name__iexact' => $name, 'page_size' => 1])['results'][0] ?? null;

        $korrespondent = $gleich && !$this->vergeben((int) $gleich['id'])
            ? $gleich
            : $this->client->json('POST', 'correspondents/', [], [
                'name' => $this->freierName($name),
                'matching_algorithm' => self::MATCH_AUTO,
                'owner' => null,
            ]);

        $eintrag->set('paperlessKorrespondentId', (int) $korrespondent['id']);
        $this->entityManager->saveEntity($eintrag, ['skipHooks' => true, 'silent' => true]);

        return (int) $korrespondent['id'];
    }

    /**
     * Eintrag des Adressbuchs zu einem paperless-Korrespondenten.
     */
    public function eintragFuer(?int $korrespondentId): ?Entity
    {
        if (!$korrespondentId) {
            return null;
        }

        foreach (self::TYPEN as $typ) {
            $e = $this->entityManager->getRDBRepository($typ)->where(['paperlessKorrespondentId' => $korrespondentId])->findOne();

            if ($e) {
                return $e;
            }
        }

        return null;
    }

    /**
     * Abgleich in beide Richtungen: Korrespondenten ohne Eintrag werden mit einer gleichnamigen
     * Institution verknüpft oder als Institution angelegt; Einträge ohne Korrespondent bekommen einen.
     *
     * @return array{uebernommen: int, verknuepft: int, abgeglichen: int, fehler: list<string>}
     * @throws Error
     */
    public function abgleichen(): array
    {
        $out = ['uebernommen' => 0, 'verknuepft' => 0, 'abgeglichen' => 0, 'fehler' => []];

        foreach ($this->client->all('correspondents/') as $k) {
            if ($this->eintragFuer((int) $k['id'])) {
                continue;
            }

            $account = $this->entityManager->getRDBRepository('Account')
                ->where(['name' => $k['name'], 'paperlessKorrespondentId' => null])
                ->findOne();

            if ($account) {
                $account->set('paperlessKorrespondentId', (int) $k['id']);
                $this->entityManager->saveEntity($account, ['skipHooks' => true, 'silent' => true]);
                $out['verknuepft']++;
            } else {
                $this->entityManager->createEntity('Account', [
                    'name' => $k['name'],
                    'paperlessKorrespondentId' => (int) $k['id'],
                    'description' => 'Aus paperless-ngx übernommen (Korrespondent).',
                ], ['skipHooks' => true]);
                $out['uebernommen']++;
            }
        }

        foreach (self::TYPEN as $typ) {
            foreach ($this->entityManager->getRDBRepository($typ)->find() as $e) {
                // ohne Korrespondent, oder Ansprechpartner mit eigenem (wird zusammengeführt)
                if ($e->get('paperlessKorrespondentId') && !$this->istAnsprechpartner($e)) {
                    continue;
                }

                try {
                    $this->sync($e);
                    $out['abgeglichen']++;
                } catch (Error $ex) {
                    $out['fehler'][] = $e->get('name') . ': ' . $ex->getMessage();
                }
            }
        }

        return $out;
    }

    public function istAnsprechpartner(Entity $e): bool
    {
        return $e->getEntityType() === 'Contact' && (bool) $e->get('accountId');
    }

    /**
     * Ansprechpartner: Korrespondent der Institution. Hatte der Kontakt früher einen eigenen, werden dessen
     * Dokumente in paperless auf die Institution umgestellt und der eigene Korrespondent entfernt.
     *
     * @throws Error
     */
    private function ueberInstitution(Entity $kontakt): ?int
    {
        $institution = $this->entityManager->getEntityById('Account', (string) $kontakt->get('accountId'));
        $ziel = $institution ? ($institution->get('paperlessKorrespondentId') ?: $this->sync($institution)) : null;
        $alt = (int) $kontakt->get('paperlessKorrespondentId');

        if ($alt && $ziel && $alt !== $ziel) {
            $ids = array_column($this->client->all('documents/', ['correspondent__id' => $alt, 'fields' => 'id']), 'id');

            if ($ids) {
                $this->client->json('POST', 'documents/bulk_edit/', [], [
                    'documents' => $ids, 'method' => 'set_correspondent', 'parameters' => ['correspondent' => $ziel],
                ]);
            }

            try {
                $this->client->json('DELETE', "correspondents/$alt/");
            } catch (Error) {
                // schon entfernt
            }
        }

        if ($alt) {
            $kontakt->set('paperlessKorrespondentId', null);
            $this->entityManager->saveEntity($kontakt, ['skipHooks' => true, 'silent' => true]);
        }

        return $ziel;
    }

    /**
     * Organisationseinheiten mit ihrer Organisation: „Jobcenter Kreis Steinfurt – Geschäftsstelle Rheine“.
     */
    private function name(Entity $e): string
    {
        $name = trim((string) $e->get('name'));

        if ($e->getEntityType() === 'Account' && $e->get('uebergeordnetId')) {
            $oben = $this->entityManager->getEntityById('Account', $e->get('uebergeordnetId'));
            $name = $oben ? $oben->get('name') . ' – ' . $name : $name;
        }

        return mb_substr($name !== '' ? $name : 'Ohne Namen', 0, 128);
    }

    private function vergeben(int $korrespondentId): bool
    {
        return (bool) $this->eintragFuer($korrespondentId);
    }

    /**
     * paperless verlangt eindeutige Namen: bei Gleichnamigen eine Nummer anhängen.
     */
    private function freierName(string $name, ?int $eigeneId = null): string
    {
        for ($i = 1; ; $i++) {
            $kandidat = $i === 1 ? $name : mb_substr($name, 0, 120) . " ($i)";
            $treffer = $this->client->json('GET', 'correspondents/', ['name__iexact' => $kandidat, 'page_size' => 1])['results'][0] ?? null;

            if (!$treffer || (int) $treffer['id'] === $eigeneId) {
                return $kandidat;
            }
        }
    }
}
