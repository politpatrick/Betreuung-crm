<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Jobs;

use Espo\Core\Job\JobDataLess;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\Modules\Betreuung\Tools\Verguetung\VerguetungsRechner;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Throwable;

/**
 * Täglich: für jeden abgelaufenen, nicht abgerechneten Zeitraum eine Aufgabe „Vergütungsantrag“
 * am Vorgang; zwei Monate vor dem Erlöschen wird sie dringend.
 */
class VerguetungFristen implements JobDataLess
{
    private const WARNUNG_TAGE = 60;
    private const PRAEFIX = 'Erlöschen droht: ';

    public function __construct(
        private EntityManager $entityManager,
        private AbrechnungService $service,
        private VerguetungsRechner $rechner,
        private Log $log,
    ) {}

    public function run(): void
    {
        $heute = date('Y-m-d');

        $cases = $this->entityManager->getRDBRepository('Case')
            ->where([
                'vorgangsart' => AbrechnungService::VORGANGSART,
                'betreuungBeginn!=' => null,
                'abrechnungsvorlageId!=' => null,
            ])
            ->find();

        foreach ($cases as $case) {
            try {
                $this->pruefe($case, $heute);
            } catch (Throwable $e) {
                $this->log->warning('Betreuung: Vergütungsfristen für Vorgang ' . $case->getId() . ': ' . $e->getMessage());
            }
        }
    }

    private function pruefe(Entity $case, string $heute): void
    {
        $vorlage = $this->service->getVorlage($case);
        $ehrenamt = $vorlage->get('art') === 'Ehrenamt';
        $beginn = (string) $case->get('betreuungBeginn');

        foreach ($this->service->offeneZeitraeume($case, $vorlage, $heute) as $z) {
            $erloeschen = $ehrenamt
                ? $this->rechner->ausschlussfristAufwand($z['bis'])
                : $this->rechner->ausschlussfrist($this->rechner->monatsEnde($beginn, $z['monatVon']));
            $key = $this->service->tagDanach($z['bis']);
            $name = ($ehrenamt ? 'Aufwandspauschale beantragen ' : 'Vergütung abrechnen ')
                . date('d.m.Y', strtotime($z['von'])) . '–' . date('d.m.Y', strtotime($z['bis']));
            $dringend = (strtotime($erloeschen) - strtotime($heute)) / 86400 <= self::WARNUNG_TAGE;

            $task = $this->entityManager->getRDBRepository('Task')
                ->where([
                    'parentType' => 'Case',
                    'parentId' => $case->getId(),
                    'fristart' => AbrechnungService::FRISTART,
                    'dateStartDate' => $key,
                ])
                ->findOne();

            if (!$task) {
                $this->entityManager->createEntity('Task', [
                    'name' => ($dringend ? self::PRAEFIX : '') . $name,
                    'status' => 'Not Started',
                    'priority' => $dringend ? 'Urgent' : 'Normal',
                    'fristart' => AbrechnungService::FRISTART,
                    'dateStartDate' => $key,
                    'dateEndDate' => min($erloeschen, date('Y-m-d', strtotime("$key +1 month"))),
                    'parentType' => 'Case',
                    'parentId' => $case->getId(),
                    'assignedUserId' => $case->get('assignedUserId'),
                    'teamsIds' => $case->getLinkMultipleIdList('teams'),
                    'description' => "Zeitraum abgelaufen, Abrechnung möglich (" . ($ehrenamt ? '§ 1878 BGB' : '§ 14 VBVG') . ").\n"
                        . 'Der Anspruch erlischt, wenn er nicht bis ' . date('d.m.Y', strtotime($erloeschen))
                        . ' gerichtlich geltend gemacht wird (' . ($ehrenamt ? '§ 1878 Abs. 4 BGB' : '§ 15 Abs. 3 VBVG') . ").\n"
                        . 'Am Vorgang unter „Vergütungsabrechnungen“ → „Nächste Abrechnung“ anlegen.',
                    'createdById' => 'system',
                ]);

                continue;
            }

            if ($dringend && !in_array($task->get('status'), ['Completed', 'Canceled'], true)
                && !str_starts_with((string) $task->get('name'), self::PRAEFIX)) {
                $task->set(['name' => self::PRAEFIX . $task->get('name'), 'priority' => 'Urgent', 'dateEndDate' => $erloeschen]);
                $this->entityManager->saveEntity($task);
            }
        }
    }
}
