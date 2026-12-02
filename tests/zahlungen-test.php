<?php
/*
 * Tests: regelmäßige Zahlungen – laufende Zahlungen zum Stichtag, Monatsbeträge, Folgezahlung, Erinnerung
 * „Weiterbewilligung beantragen“. Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/zahlungen-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

use Espo\Modules\Betreuung\Tools\Zahlungen\Zahlungen;

$t = EspoTest::start();
$em = $t->em();
$z = $t->create(Zahlungen::class);

$p = $t->person(['lastName' => 'Zahlungen']);
$drv = $em->createEntity('Account', ['name' => 'Deutsche Rentenversicherung Test']);
$neu = fn (array $w) => $em->createEntity('BetreuungZahlung', $w + ['betreuterId' => $p->getId(), 'turnus' => 'monatlich']);

$rente = $neu(['name' => 'Altersrente', 'richtung' => 'Einnahme', 'betrag' => 1200.0, 'beginn' => '2025-01-01',
    'partnerType' => 'Account', 'partnerId' => $drv->getId()]);
$neu(['name' => 'Miete', 'richtung' => 'Ausgabe', 'betrag' => 500.0, 'beginn' => '2024-05-01']);
$neu(['name' => 'Haftpflicht', 'richtung' => 'Ausgabe', 'betrag' => 60.0, 'turnus' => 'jährlich', 'beginn' => '2024-01-01']);
$bg = $neu(['name' => 'Bürgergeld', 'richtung' => 'Einnahme', 'betrag' => 300.0, 'beginn' => '2026-01-01', 'ende' => '2026-12-31',
    'weiterbewilligung' => true]);
$neu(['name' => 'Alte Leistung', 'richtung' => 'Einnahme', 'betrag' => 99.0, 'beginn' => '2024-01-01', 'ende' => '2025-12-31']);

$l = $z->laufend($p->getId(), '2026-06-30');
check('Einnahmen zum Stichtag', array_column($l['einnahmen'], 'bezeichnung'), ['Altersrente', 'Bürgergeld']);
check('von wem', $l['einnahmen'][0]['partner'], 'Deutsche Rentenversicherung Test');
check('Ausgaben zum Stichtag', array_column($l['ausgaben'], 'bezeichnung'), ['Haftpflicht', 'Miete']);
check('jährlich auf den Monat', $l['ausgaben'][0]['monatlich'], 5.0);
check('Summen und Saldo', [$l['summeEinnahmen'], $l['summeAusgaben'], $l['saldo']], [1500.0, 505.0, 995.0]);

// Folgezahlung: Rentenerhöhung ab 01.07.2026, alte Zahlung endet am Vortag
$neu(['name' => 'Altersrente', 'richtung' => 'Einnahme', 'betrag' => 1250.0, 'beginn' => '2026-07-01', 'vorgaengerId' => $rente->getId(),
    'partnerType' => 'Account', 'partnerId' => $drv->getId()]);
check('Vorgänger endet am Vortag', $em->getEntityById('BetreuungZahlung', $rente->getId())->get('ende'), '2026-06-30');
check('bis 30.06. alte Rente', array_column($z->laufend($p->getId(), '2026-06-30')['einnahmen'], 'betrag'), [1200.0, 300.0]);
check('ab 01.07. neue Rente', array_column($z->laufend($p->getId(), '2026-07-01')['einnahmen'], 'betrag'), [1250.0, 300.0]);

// Weiterbewilligung: eine Aufgabe 6 Wochen vor Ende, verschoben, bei Abwahl abgebrochen
$auf = fn () => array_map(fn ($a) => [$a->get('status'), $a->get('dateEndDate'), $a->get('fristart')], iterator_to_array(
    $em->getRDBRepository('Task')->where(['zahlungId' => $bg->getId()])->find()));
check('Weiterbewilligung: Aufgabe', $auf(), [['Not Started', '2026-11-19', 'Antrag']]);
$bg->set('ende', '2027-03-31');
$em->saveEntity($bg);
check('neues Ende: verschoben', $auf(), [['Not Started', '2027-02-17', 'Antrag']]);
$bg->set('weiterbewilligung', false);
$em->saveEntity($bg);
check('abgewählt: abgebrochen', $auf(), [['Canceled', '2027-02-17', 'Antrag']]);

$t->ende();
fertig();
