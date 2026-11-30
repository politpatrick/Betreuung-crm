<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Adressbuch;

use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Wer mit einer betreuten Person zu tun hat, steht an ihr unter „Institutionen“ bzw. „Kontaktpersonen“:
 * Absender, Empfänger und Ansprechpartner ihrer Dokumente sowie Institution und Kontakte ihrer Vorgänge.
 * Das Betreuungsgericht hat ein eigenes Feld und wird nicht zusätzlich als Institution verknüpft.
 */
class PersonVerknuepfung
{
    public function __construct(private EntityManager $entityManager) {}

    public function fuerDokument(Entity $doc): void
    {
        $beteiligte = [];

        foreach (['absender', 'empfaenger'] as $feld) {
            $beteiligte[] = [(string) $doc->get($feld . 'Type'), (string) $doc->get($feld . 'Id')];
        }

        $beteiligte[] = ['Contact', (string) $doc->get('ansprechpartnerId')];

        // beim Speichern stehen die Personen schon im Feld, auch wenn die Beziehung noch nicht geschrieben ist
        $personIds = $doc->has('betreuteIds') ? (array) $doc->get('betreuteIds')
            : array_map(fn ($p) => $p->getId(), iterator_to_array(
                $this->entityManager->getRDBRepository('Document')->getRelation($doc, 'betreute')->find()));

        foreach ($personIds as $personId) {
            $person = $this->entityManager->getEntityById('Betreuter', $personId);

            foreach ($person ? $beteiligte : [] as [$typ, $id]) {
                $this->verknuepfe($person, $typ, $id);
            }
        }
    }

    public function fuerVorgang(Entity $case): void
    {
        $person = $case->get('betreuterId') ? $this->entityManager->getEntityById('Betreuter', $case->get('betreuterId')) : null;

        if (!$person) {
            return;
        }

        $this->verknuepfe($person, 'Account', (string) $case->get('accountId'));

        foreach ($case->getLinkMultipleIdList('contacts') as $id) {
            $this->verknuepfe($person, 'Contact', $id);
        }
    }

    /**
     * Bestand nachtragen (Installation/Update).
     */
    public function alle(): void
    {
        foreach ($this->entityManager->getRDBRepository('Document')->where(['absenderId!=' => null])->find() as $doc) {
            $this->fuerDokument($doc);
        }

        foreach ($this->entityManager->getRDBRepository('Case')->where(['betreuterId!=' => null])->find() as $case) {
            $case->loadLinkMultipleField('contacts');
            $this->fuerVorgang($case);
        }
    }

    private function verknuepfe(Entity $person, string $typ, string $id): void
    {
        if ($id === '' || !in_array($typ, ['Account', 'Contact'], true)) {
            return;
        }

        if ($typ === 'Account' && $id === $person->get('betreuungsgerichtId')) {
            return;
        }

        $eintrag = $this->entityManager->getEntityById($typ, $id);

        if (!$eintrag) {
            return;
        }

        $beziehung = $this->entityManager->getRDBRepository('Betreuter')
            ->getRelation($person, $typ === 'Account' ? 'institutionen' : 'kontakte');

        if (!$beziehung->isRelated($eintrag)) {
            $beziehung->relate($eintrag);
        }

        // Ansprechpartner: auch dessen Institution
        if ($typ === 'Contact' && $eintrag->get('accountId')) {
            $this->verknuepfe($person, 'Account', (string) $eintrag->get('accountId'));
        }
    }
}
