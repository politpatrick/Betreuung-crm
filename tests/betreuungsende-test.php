<?php
/*
 * Tests: Ablauf beim Betreuungsende (Aufhebung, Abgabe, Tod) – Abschlussaufgaben, Ende-Datum, keine Folgefristen danach.
 * Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/betreuungsende-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

$t = EspoTest::start();
$em = $t->em();

$ende = fn ($p) => array_map(fn ($a) => $a->get('name'), iterator_to_array($em->getRDBRepository('Task')
    ->where(['betreuterId' => $p->getId(), 'fristart' => 'Betreuungsende'])->order('name')->find()));
$person = function (string $name) use ($t, $em) {
    $p = $t->person(['lastName' => $name, 'bestellungsdatum' => '2025-01-01', 'fristenAngelegt' => true]);
    $rb = $em->createEntity('Case', ['name' => 'Rechtliche Betreuung', 'vorgangsart' => 'Rechtliche Betreuung',
        'betreuterId' => $p->getId(), 'status' => 'Offen', 'betreuungBeginn' => '2025-01-01']);

    return [$p, $rb];
};

// Abgabe (Betreuerwechsel): Schlussbericht, Herausgabe an Nachfolge, Schlussrechnung, Mitteilungen
[$a, $rbA] = $person('Abgabe');
$rbA->set('betreuungEnde', '2026-11-30');
$em->saveEntity($rbA);
$a->set('status', 'Abgegeben');
$em->saveEntity($a);
$namen = $ende($a);
check('Abgabe: Schlussbericht', (bool) preg_grep('/^Schlussbericht/', $namen), true);
check('Abgabe: Herausgabe an Nachfolge', (bool) preg_grep('/herausgeben.*Nachfolge/u', $namen), true);
check('Abgabe: Schlussrechnung', (bool) preg_grep('/^Schlussrechnung/', $namen), true);
check('Abgabe: Mitteilungen', (bool) preg_grep('/mitteilen/', $namen), true);
$sr = $em->getRDBRepository('Task')->where(['betreuterId' => $a->getId(), 'name*' => 'Schlussrechnung%'])->findOne();
check('am Vorgang Rechtliche Betreuung, fällig 6 Wochen nach Ende', [$sr->get('parentId'), $sr->get('dateEndDate')], [$rbA->getId(), '2027-01-11']);

// erneut gespeichert: nichts doppelt
$a->set('description', 'x');
$em->saveEntity($a);
check('erneut gespeichert: nichts doppelt', count($ende($a)), count($namen));

// Tod: Ende-Datum aus dem Sterbedatum, Gericht unterrichten, Herausgabe an Erben, kein Schlussbericht
[$v, $rbV] = $person('Tod');
$offen = $em->createEntity('Task', ['name' => 'Widerspruch Pflegekasse', 'fristart' => 'Widerspruch', 'status' => 'Not Started',
    'dateEndDate' => '2026-12-20', 'parentType' => 'Betreuter', 'parentId' => $v->getId()]);
$v->set(['status' => 'Verstorben', 'sterbedatum' => '2026-11-20']);
$em->saveEntity($v);
$namen = $ende($v);
check('Tod: Ende-Datum = Sterbedatum', $em->getEntityById('Case', $rbV->getId())->get('betreuungEnde'), '2026-11-20');
check('Tod: Gericht unterrichten', (bool) preg_grep('/Tod.*unterrichten|unterrichten.*Tod/u', $namen), true);
check('Tod: Herausgabe an Erben', (bool) preg_grep('/Erben/u', $namen), true);
check('Tod: kein Schlussbericht', (bool) preg_grep('/^Schlussbericht/', $namen), false);
check('offene Aufgabe bleibt offen', $em->getEntityById('Task', $offen->getId())->get('status'), 'Not Started');
check('offene Aufgaben gemeldet', (bool) preg_grep('/Offene Aufgaben prüfen \(1\)/u', $namen), true);

// Nach dem Ende: keine Folgefrist mehr
$jb = $em->createEntity('Task', ['name' => 'Jahresbericht', 'fristart' => 'Jahresbericht', 'status' => 'Not Started',
    'dateEndDate' => '2026-01-01', 'parentType' => 'Betreuter', 'parentId' => $v->getId()]);
$jb->set('status', 'Completed');
$em->saveEntity($jb);
check('nach dem Ende keine Folgefrist', $em->getRDBRepository('Task')->where(['betreuterId' => $v->getId(), 'fristart' => 'Jahresbericht', 'dateEndDate' => '2027-01-01'])->count(), 0);

// Aufhebung: Herausgabe an die Person selbst
[$h] = $person('Aufhebung');
$h->set('status', 'Aufgehoben');
$em->saveEntity($h);
check('Aufhebung: Herausgabe an die Person', (bool) preg_grep('/an die betreute Person/u', $ende($h)), true);

$t->ende();
fertig();
