<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Fristen;

use Espo\Core\Acl;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\ORM\EntityManager;
use stdClass;

/**
 * Offene Fristen einer betreuten Person: Aufgaben direkt an der Person UND an ihren Vorgängen.
 * EspoCRMs eigenes Aufgaben-Panel zeigt nur die direkten.
 */
class PersonFristen
{
    private const CLOSED = ['Completed', 'Canceled'];

    public function __construct(
        private EntityManager $entityManager,
        private Acl $acl,
    ) {}

    /**
     * @throws Forbidden
     * @throws NotFound
     */
    public function get(string $betreuterId): stdClass
    {
        $betreuter = $this->entityManager->getEntityById('Betreuter', $betreuterId);

        if (!$betreuter) {
            throw new NotFound();
        }

        if (!$this->acl->checkEntityRead($betreuter)) {
            throw new Forbidden();
        }

        $caseNames = [];

        foreach ($this->entityManager->getRDBRepository('Case')
            ->select(['id', 'name'])
            ->where(['betreuterId' => $betreuterId])
            ->find() as $case) {
            $caseNames[$case->getId()] = $case->get('name');
        }

        $or = [['parentType' => 'Betreuter', 'parentId' => $betreuterId]];

        if ($caseNames) {
            $or[] = ['parentType' => 'Case', 'parentId' => array_keys($caseNames)];
        }

        $tasks = $this->entityManager->getRDBRepository('Task')
            ->where(['OR' => $or, 'status!=' => self::CLOSED])
            ->order('dateEnd', 'ASC')
            ->limit(0, 200)
            ->find();

        $list = [];
        $hidden = 0;

        foreach ($tasks as $task) {
            if (!$this->acl->checkEntityRead($task)) {
                $hidden++;

                continue;
            }

            $list[] = [
                'id' => $task->getId(),
                'name' => $task->get('name'),
                'dateEnd' => $task->get('dateEndDate') ?? substr((string) $task->get('dateEnd'), 0, 10) ?: null,
                'dateStart' => $task->get('dateStartDate') ?? (substr((string) $task->get('dateStart'), 0, 10) ?: null),
                'fristart' => $task->get('fristart'),
                'status' => $task->get('status'),
                'priority' => $task->get('priority'),
                'vorgang' => $task->get('parentType') === 'Case'
                    ? ['id' => $task->get('parentId'), 'name' => $caseNames[$task->get('parentId')] ?? null]
                    : null,
                'assignedUserName' => $task->get('assignedUserName'),
                'canEdit' => $this->acl->checkEntityEdit($task),
            ];
        }

        // Ohne Datum ans Ende.
        usort($list, fn ($a, $b) => [$a['dateEnd'] === null, $a['dateEnd']] <=> [$b['dateEnd'] === null, $b['dateEnd']]);

        return (object) ['list' => $list, 'hidden' => $hidden, 'today' => date('Y-m-d')];
    }
}
