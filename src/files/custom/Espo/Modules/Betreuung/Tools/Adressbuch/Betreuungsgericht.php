<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Adressbuch;

use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Das Betreuungsverfahren ist der Vorgang „Rechtliche Betreuung“; sein Gericht ist dessen Institution. Feld
 * „Betreuungsgericht“ an der Person (genaue Stelle, z. B. die Einheit, für Vergütungsantrag und Briefe) und
 * Institution des Vorgangs (Organisation) werden abgeglichen – gepflegt wird an einer der beiden Stellen.
 */
class Betreuungsgericht
{
    public function __construct(
        private EntityManager $entityManager,
        private Organisation $organisation,
    ) {}

    /**
     * Vor dem Speichern eines neuen Vorgangs „Rechtliche Betreuung“ ohne Institution: Gericht der Person.
     */
    public function fuerNeuenVorgang(Entity $case): void
    {
        if ($case->get('vorgangsart') !== AbrechnungService::VORGANGSART || $case->get('accountId') || !$case->get('betreuterId')) {
            return;
        }

        $gericht = $this->entityManager->getEntityById('Betreuter', $case->get('betreuterId'))?->get('betreuungsgerichtId');

        if ($gericht) {
            $case->set('accountId', $gericht);
        }
    }

    /**
     * Gericht an der Person geändert → Institution des Vorgangs „Rechtliche Betreuung“.
     */
    public function vorgangAusPerson(Entity $person): void
    {
        $gericht = $this->gericht($person->get('betreuungsgerichtId'));

        if (!$gericht) {
            return;
        }

        foreach ($this->vorgaenge($person->getId()) as $case) {
            if ($case->get('accountId') !== $gericht->getId()) {
                $case->set('accountId', $gericht->getId());
                $this->entityManager->saveEntity($case);
            }
        }
    }

    /**
     * Institution des Vorgangs „Rechtliche Betreuung“ geändert → Gericht an der Person, sofern es nicht
     * schon eine Stelle (Einheit) dieser Organisation ist.
     */
    public function personAusVorgang(Entity $case): void
    {
        if ($case->get('vorgangsart') !== AbrechnungService::VORGANGSART || !$case->get('accountId') || !$case->get('betreuterId')) {
            return;
        }

        $person = $this->entityManager->getEntityById('Betreuter', $case->get('betreuterId'));

        if (!$person || $this->gericht($person->get('betreuungsgerichtId'))?->getId() === $case->get('accountId')) {
            return;
        }

        $person->set('betreuungsgerichtId', $case->get('accountId'));
        $this->entityManager->saveEntity($person);
    }

    /**
     * Bestand (Installation/Update): Person → Vorgang, sonst Vorgang → Person.
     */
    public function alle(): void
    {
        foreach ($this->entityManager->getRDBRepository('Case')
            ->where(['vorgangsart' => AbrechnungService::VORGANGSART, 'betreuterId!=' => null])->find() as $case) {
            $person = $this->entityManager->getEntityById('Betreuter', $case->get('betreuterId'));

            if ($person && $person->get('betreuungsgerichtId')) {
                $this->vorgangAusPerson($person);
            } else {
                $this->personAusVorgang($case);
            }
        }
    }

    /**
     * Organisation des Gerichts (am Vorgang steht immer die Organisation).
     */
    private function gericht(?string $id): ?Entity
    {
        $stelle = $id ? $this->entityManager->getEntityById('Account', $id) : null;

        return $stelle ? $this->organisation->wurzel($stelle) : null;
    }

    /**
     * @return iterable<Entity>
     */
    private function vorgaenge(string $betreuterId): iterable
    {
        return $this->entityManager->getRDBRepository('Case')
            ->where(['betreuterId' => $betreuterId, 'vorgangsart' => AbrechnungService::VORGANGSART])
            ->find();
    }
}
