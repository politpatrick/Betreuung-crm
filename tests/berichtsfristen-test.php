<?php
/*
 * Tests für die Berichtsfristen (Vermögensverzeichnis, Anfangs-/Jahresbericht, Rechnungslegung, Überprüfung,
 * Folgefristen) gegen EspoCRM; alles wird zurückgerollt. Aufruf: php tests/berichtsfristen-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

$t = EspoTest::start();
$em = $t->em();

/** Offene Aufgaben der Person: fristart => Liste der Fälligkeiten */
$offen = function (string $personId) use ($em): array {
    $r = [];
    foreach ($em->getRDBRepository('Task')->where(['betreuterId' => $personId, 'status!=' => ['Completed', 'Canceled']])
                ->order('dateEndDate')->find() as $a) {
        $r[$a->get('fristart')][] = $a->get('dateEndDate');
    }
    ksort($r);

    return $r;
};
$erst = fn (array $o) => array_map(fn ($l) => $l[0], array_intersect_key($o,
    array_flip(['Anfangsbericht', 'Jahresbericht', 'Rechnungslegung', 'Vermögensverzeichnis'])));

// Erstfristen ab Bestellung, Monatsende gekappt
$p = $t->person(['bestellungsdatum' => '2026-01-31']);
check('vier Erstfristen', $erst($offen($p->getId())),
    ['Anfangsbericht' => '2026-04-30', 'Jahresbericht' => '2027-01-31', 'Rechnungslegung' => '2027-01-31', 'Vermögensverzeichnis' => '2026-02-28']);
check('je Art genau eine', array_map('count', $erst($offen($p->getId())) ? array_intersect_key($offen($p->getId()), $erst($offen($p->getId()))) : []),
    ['Anfangsbericht' => 1, 'Jahresbericht' => 1, 'Rechnungslegung' => 1, 'Vermögensverzeichnis' => 1]);

// Erneutes Speichern legt nichts nach
$p->set('description', 'geändert');
$em->saveEntity($p);
check('erneut gespeichert: weiterhin vier', array_sum(array_map('count', array_intersect_key($offen($p->getId()), $erst($offen($p->getId()))))), 4);

// Überprüfung: eine offene Aufgabe, bei neuem Datum verschoben
$p->set('ueberpruefungBis', '2031-06-10');
$em->saveEntity($p);
$p->set('ueberpruefungBis', '2031-09-30');
$em->saveEntity($p);
check('Überprüfung: genau eine, verschoben', $offen($p->getId())['Überprüfung/Verlängerung'] ?? [], ['2031-06-30']);

// Überprüfung geleert: Aufgabe bleibt unverändert
$p->set('ueberpruefungBis', null);
$em->saveEntity($p);
check('Überprüfung geleert: unverändert', $offen($p->getId())['Überprüfung/Verlängerung'] ?? [], ['2031-06-30']);

// Bestand: bereits angelegte Fristen werden nicht nachgelegt
$alt = $t->person(['lastName' => 'Bestand', 'bestellungsdatum' => '2025-03-01', 'fristenAngelegt' => true]);
check('fristenAngelegt: keine Erstfristen', $erst($offen($alt->getId())), []);

// Folgefristen: Jahresbericht erledigt → einmal nächster Jahresbericht, gleicher Bezug
$aufgabe = fn (string $art) => $em->getRDBRepository('Task')
    ->where(['betreuterId' => $p->getId(), 'fristart' => $art])->order('dateEndDate')->findOne();
$jb = $aufgabe('Jahresbericht');
$jb->set('status', 'Completed');
$em->saveEntity($jb);
$folge = $offen($p->getId())['Jahresbericht'] ?? [];
check('Folgefrist Jahresbericht', $folge, ['2028-01-31']);
$neu = $em->getRDBRepository('Task')->where(['betreuterId' => $p->getId(), 'fristart' => 'Jahresbericht', 'dateEndDate' => '2028-01-31'])->findOne();
check('Folgefrist am gleichen Bezug', [$neu?->get('parentType'), $neu?->get('parentId')], [$jb->get('parentType'), $jb->get('parentId')]);

// Wieder geöffnet und erneut erledigt → keine zweite Folgefrist
$jb->set('status', 'Not Started');
$em->saveEntity($jb);
$jb->set('status', 'Completed');
$em->saveEntity($jb);
check('erneut erledigt: eine Folgefrist', $offen($p->getId())['Jahresbericht'] ?? [], ['2028-01-31']);

// Andere Aufgabenarten: keine Folgefrist
$antrag = $em->createEntity('Task', ['name' => 'Antrag Test', 'fristart' => 'Antrag', 'status' => 'Not Started',
    'dateEndDate' => '2026-06-01', 'parentType' => 'Betreuter', 'parentId' => $p->getId()]);
$antrag->set('status', 'Completed');
$em->saveEntity($antrag);
check('Antrag erledigt: keine Folgefrist', $offen($p->getId())['Antrag'] ?? [], []);

// Am Vorgang „Rechtliche Betreuung“: Folgefrist bleibt dort
$q = $t->person(['lastName' => 'Vorgang', 'bestellungsdatum' => '2026-03-15']);
$rb = $em->createEntity('Case', ['name' => 'Rechtliche Betreuung', 'vorgangsart' => 'Rechtliche Betreuung',
    'betreuterId' => $q->getId(), 'status' => 'Offen']);
$rl = $em->getRDBRepository('Task')->where(['betreuterId' => $q->getId(), 'fristart' => 'Rechnungslegung'])->findOne();
check('Rechnungslegung am Vorgang', [$rl->get('parentType'), $rl->get('parentId')], ['Case', $rb->getId()]);
$rl->set('status', 'Completed');
$em->saveEntity($rl);
$rl2 = $em->getRDBRepository('Task')->where(['betreuterId' => $q->getId(), 'fristart' => 'Rechnungslegung', 'dateEndDate' => '2028-03-15'])->findOne();
check('Folgefrist am Vorgang', [$rl2?->get('parentType'), $rl2?->get('parentId')], ['Case', $rb->getId()]);

$t->ende();
fertig();
