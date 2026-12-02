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
 * Betreuungsende (Glossar): Wechselt der Aktenstatus auf Aufgehoben, Abgegeben oder Verstorben, entsteht einmal die
 * Abschlussliste am Vorgang „Rechtliche Betreuung“ – je nach Weg Schlussbericht (§ 1863 Abs. 4 BGB), Herausgabe
 * (§ 1872 Abs. 1 BGB) an Person, Nachfolge oder Erben, Schlussrechnung (§ 1872 Abs. 2 BGB), Mitteilungen; beim Tod
 * das Ende-Datum aus dem Sterbedatum. Offene Aufgaben bleiben offen und werden in einer Aufgabe gemeldet.
 * Die Fristen sind Vorschläge; maßgeblich ist, was das Gericht anfordert.
 */
class Betreuungsende
{
    public const FRISTART = 'Betreuungsende';
    public const STATUS = ['Aufgehoben', 'Abgegeben', 'Verstorben'];
    private const ERLEDIGT = ['Completed', 'Canceled'];

    public function __construct(private EntityManager $entityManager) {}

    public static function beendet(?string $status): bool
    {
        return in_array($status, self::STATUS, true) || $status === 'Archiviert';
    }

    public function abschluss(Entity $person): int
    {
        $status = $person->get('status');
        $repo = $this->entityManager->getRDBRepository('Task');

        if (!in_array($status, self::STATUS, true)
            || $repo->where(['betreuterId' => $person->getId(), 'fristart' => self::FRISTART])->findOne()) {
            return 0;
        }

        $rb = $this->entityManager->getRDBRepository('Case')
            ->where(['betreuterId' => $person->getId(), 'vorgangsart' => AbrechnungService::VORGANGSART])
            ->findOne();

        if ($rb && !$rb->get('betreuungEnde') && $status === 'Verstorben' && $person->get('sterbedatum')) {
            $rb->set('betreuungEnde', $person->get('sterbedatum'));
            $this->entityManager->saveEntity($rb);
        }

        $ende = $rb?->get('betreuungEnde') ?: ($status === 'Verstorben' ? $person->get('sterbedatum') : null) ?: date('Y-m-d');
        $an = ['Aufgehoben' => 'an die betreute Person', 'Abgegeben' => 'an die Nachfolge', 'Verstorben' => 'an die Erben'][$status];

        // Offene Aufgaben vor dem Anlegen der Abschlussliste erfassen
        $offen = array_map(fn ($a) => '- ' . ($a->get('dateEndDate') ? date('d.m.Y', strtotime($a->get('dateEndDate'))) . ' ' : '') . $a->get('name'),
            iterator_to_array($repo->where(['betreuterId' => $person->getId(), 'status!=' => self::ERLEDIGT])->order('dateEndDate')->find()));

        $liste = [];

        if ($status === 'Verstorben') {
            $liste[] = ['Betreuungsgericht über den Tod unterrichten', 1, 'Sterbeurkunde bzw. Mitteilung an das Betreuungsgericht.'];
        }

        if ($status === 'Abgegeben') {
            $liste[] = ['Schlussbericht (§ 1863 Abs. 4 BGB)', 4, 'Änderungen der persönlichen Verhältnisse seit dem letzten Jahresbericht; Vorlage „Schlussbericht“.'];
        }

        $liste[] = ["Vermögen und Unterlagen herausgeben – $an (§ 1872 Abs. 1 BGB)", 4, 'Herausgabe mit Nachweis (Übergabeprotokoll) – im Schlussbericht angeben.'];
        $liste[] = ['Schlussrechnung einreichen (§ 1872 Abs. 2 BGB)', 6, 'Wenn die Vermögenssorge zum Aufgabenkreis gehörte; Frist des Gerichts beachten.'];
        $liste[] = ['Ende der Betreuung mitteilen (Bank, Sozialleistungsträger, Vermieter, Krankenkasse)', 2, 'Vollmachten und Postumleitung beenden.'];

        if ($offen) {
            $liste[] = ['Offene Aufgaben prüfen (' . count($offen) . ')', 1, "Noch offen – erledigen, übergeben oder abbrechen:\n" . implode("\n", $offen)];
        }

        foreach ($liste as [$titel, $wochen, $hinweis]) {
            $this->entityManager->createEntity('Task', [
                'name' => $titel . ' – ' . $person->get('name'),
                'fristart' => self::FRISTART,
                'status' => 'Not Started',
                'dateEndDate' => date('Y-m-d', strtotime("$ende +$wochen weeks")),
                'parentType' => $rb ? 'Case' : 'Betreuter',
                'parentId' => $rb ? $rb->getId() : $person->getId(),
                'assignedUserId' => $person->get('assignedUserId'),
                'teamsIds' => $person->getLinkMultipleIdList('teams'),
                'description' => $hinweis,
            ]);
        }

        return count($liste);
    }
}
