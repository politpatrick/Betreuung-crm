<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Fristen;

use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Aufgaben gehören, wenn möglich, zu einem Vorgang. Berichtspflichten und Vergütungsanträge gehören zum
 * Vorgang „Rechtliche Betreuung“ der Person – auch die automatisch angelegten und ihre Folgefristen.
 */
class VorgangZuordnung
{
    public const BETREUUNGSAUFGABEN = [
        'Vermögensverzeichnis', 'Anfangsbericht', 'Jahresbericht', 'Rechnungslegung',
        'Überprüfung/Verlängerung', 'Vergütungsantrag',
    ];

    public function __construct(private EntityManager $entityManager) {}

    /**
     * Vor dem Speichern: Berichtsaufgabe an der Person → Vorgang „Rechtliche Betreuung“.
     */
    public function fuerAufgabe(Entity $task): void
    {
        if ($task->get('parentType') !== 'Betreuter' || !in_array($task->get('fristart'), self::BETREUUNGSAUFGABEN, true)) {
            return;
        }

        $vorgang = $this->rechtlicheBetreuung((string) $task->get('parentId'));

        if ($vorgang) {
            $task->set(['parentType' => 'Case', 'parentId' => $vorgang->getId(), 'parentName' => $vorgang->get('name')]);
        }
    }

    /**
     * Vorgang „Rechtliche Betreuung“ neu: offene Berichtsaufgaben der Person dorthin.
     */
    public function zumVorgang(Entity $vorgang): void
    {
        $aufgaben = $this->entityManager->getRDBRepository('Task')
            ->where([
                'parentType' => 'Betreuter',
                'parentId' => $vorgang->get('betreuterId'),
                'fristart' => self::BETREUUNGSAUFGABEN,
                'status!=' => ['Completed', 'Canceled'],
            ])
            ->find();

        foreach ($aufgaben as $task) {
            $task->set(['parentType' => 'Case', 'parentId' => $vorgang->getId(), 'betreuterId' => $vorgang->get('betreuterId')]);
            $this->entityManager->saveEntity($task, ['skipHooks' => true, 'silent' => true]);
        }
    }

    /**
     * Bestand (Installation/Update).
     */
    public function alle(): void
    {
        foreach ($this->entityManager->getRDBRepository('Case')
            ->where(['vorgangsart' => AbrechnungService::VORGANGSART, 'status!=' => 'Abgeschlossen'])->find() as $vorgang) {
            $this->zumVorgang($vorgang);
        }
    }

    private function rechtlicheBetreuung(string $betreuterId): ?Entity
    {
        return $betreuterId === '' ? null : $this->entityManager->getRDBRepository('Case')
            ->where(['betreuterId' => $betreuterId, 'vorgangsart' => AbrechnungService::VORGANGSART, 'status!=' => 'Abgeschlossen'])
            ->findOne();
    }
}
