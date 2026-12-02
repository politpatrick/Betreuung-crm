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
 * Genehmigungen des Betreuungsgerichts (Unterbringung, freiheitsentziehende und ärztliche Maßnahmen, Wohnungsaufgabe,
 * Grundstücks- und Erbschaftsgeschäfte): Name, Zuständigkeit und je erteilter Genehmigung mit „Gültig bis“ genau eine
 * offene Aufgabe „Verlängerung prüfen“ – 6 Wochen vorher, bei einstweiliger Anordnung eine Woche. Endet oder
 * scheitert die Genehmigung, wird die Aufgabe abgebrochen.
 */
class Genehmigungsfristen
{
    public const FRISTART = 'Genehmigung beantragen';
    public const VORLAUF_WOCHEN = 6;
    public const VORLAUF_EINSTWEILIG_WOCHEN = 1;
    private const ERLEDIGT = ['Completed', 'Canceled'];

    public function __construct(private EntityManager $entityManager) {}

    /** Vor dem Speichern: Name aus Art und Person, Zuständigkeit von der Person. */
    public function vorbereiten(Entity $g): void
    {
        $person = $g->get('betreuterId') ? $this->entityManager->getEntityById('Betreuter', $g->get('betreuterId')) : null;
        $g->set('name', mb_substr($g->get('art') . ($person ? ' – ' . $person->get('name') : ''), 0, 255));

        if ($person && $g->isNew()) {
            $g->get('assignedUserId') || $g->set('assignedUserId', $person->get('assignedUserId'));
            $g->getLinkMultipleIdList('teams') || $g->set('teamsIds', $person->getLinkMultipleIdList('teams'));
        }
    }

    /** Nach dem Speichern: Aufgabe „Verlängerung prüfen“ anlegen, verschieben oder abbrechen. */
    public function aufgabe(Entity $g): void
    {
        $offen = $this->entityManager->getRDBRepository('Task')
            ->where(['genehmigungId' => $g->getId(), 'status!=' => self::ERLEDIGT])
            ->findOne();

        if (in_array($g->get('status'), ['Abgelehnt', 'Beendet'], true)) {
            if ($offen) {
                $offen->set('status', 'Canceled');
                $this->entityManager->saveEntity($offen);
            }

            return;
        }

        if ($g->get('status') !== 'Erteilt' || !$g->get('gueltigBis')) {
            return;
        }

        $wochen = $g->get('einstweilig') ? self::VORLAUF_EINSTWEILIG_WOCHEN : self::VORLAUF_WOCHEN;
        $faellig = date('Y-m-d', strtotime($g->get('gueltigBis') . " -$wochen weeks"));

        if ($offen) {
            if ($offen->get('dateEndDate') !== $faellig) {
                $offen->set('dateEndDate', $faellig);
                $this->entityManager->saveEntity($offen);
            }

            return;
        }

        $this->entityManager->createEntity('Task', [
            'name' => 'Verlängerung prüfen: ' . $g->get('name'),
            'fristart' => self::FRISTART,
            'status' => 'Not Started',
            'dateEndDate' => $faellig,
            'genehmigungId' => $g->getId(),
            'parentType' => $g->get('vorgangId') ? 'Case' : 'Betreuter',
            'parentId' => $g->get('vorgangId') ?: $g->get('betreuterId'),
            'assignedUserId' => $g->get('assignedUserId'),
            'teamsIds' => $g->getLinkMultipleIdList('teams'),
            'description' => 'Genehmigung gültig bis ' . date('d.m.Y', strtotime($g->get('gueltigBis')))
                . '. Ist die Maßnahme weiter nötig, rechtzeitig die Verlängerung beantragen; endet sie früher, das Gericht '
                . 'unterrichten (§ 1831 Abs. 3 BGB) und die Genehmigung auf „Beendet“ setzen.',
        ]);
    }
}
