<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Fristen;

use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Jede Aufgabe kennt ihre betreute Person (Feld „Betreute Person“), auch wenn sie an einem Vorgang hängt:
 * für Listen, Filter, Kalender und das Aufgaben-Panel an der Person.
 */
class AufgabePerson
{
    public function __construct(private EntityManager $entityManager) {}

    public function setzen(Entity $task): void
    {
        $id = match ($task->get('parentType')) {
            'Betreuter' => $task->get('parentId'),
            'Case' => $this->entityManager->getEntityById('Case', (string) $task->get('parentId'))?->get('betreuterId'),
            default => $task->get('betreuterId'),
        };

        if ($id !== $task->get('betreuterId')) {
            $task->set('betreuterId', $id ?: null);
        }
    }

    /**
     * Vorgang hat die Person gewechselt: seine Aufgaben mitnehmen.
     */
    public function fuerVorgang(Entity $case): void
    {
        $this->entityManager->getQueryExecutor()->execute(
            $this->entityManager->getQueryBuilder()->update()->in('Task')
                ->set(['betreuterId' => $case->get('betreuterId')])
                ->where(['parentType' => 'Case', 'parentId' => $case->getId()])
                ->build()
        );
    }

    /**
     * Bestand nachtragen (Installation/Update).
     */
    public function alle(): void
    {
        $pdo = $this->entityManager->getPDO();
        $pdo->exec("UPDATE task SET betreuter_id = parent_id WHERE parent_type = 'Betreuter' AND deleted = 0");
        $pdo->exec("UPDATE task t JOIN `case` c ON c.id = t.parent_id SET t.betreuter_id = c.betreuter_id
            WHERE t.parent_type = 'Case' AND t.deleted = 0");
    }
}
