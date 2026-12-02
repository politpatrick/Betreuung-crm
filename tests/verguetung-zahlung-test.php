<?php
/*
 * Tests: Zahlungseingang einer festgesetzten Vergütung nachhalten (Aufgabe „Zahlungseingang prüfen“).
 * Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/verguetung-zahlung-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;

$t = EspoTest::start();
$em = $t->em();

$p = $t->person(['lastName' => 'Vergütung', 'bestellungsdatum' => '2025-01-01', 'verguetung' => 'Mittellos (Staatskasse)',
    'addressStreet' => 'Teststraße 1', 'addressPostalCode' => '12345', 'addressCity' => 'Musterstadt']);
$vorlage = $em->getRDBRepository(AbrechnungService::VORLAGE)->where(['art*' => '%Stufe%'])->findOne()
    ?? $em->getRDBRepository(AbrechnungService::VORLAGE)->findOne();
// Rechnungsangaben (Pflicht beim Ausstellen); wird zurückgerollt
$vorlage->set(['absenderName' => 'Test Büro', 'absenderStrasse' => 'Weg 1', 'absenderPlz' => '12345', 'absenderOrt' => 'Musterstadt',
    'steuernummer' => '123/456/78901']);
$em->saveEntity($vorlage);
$rb = $em->createEntity('Case', ['name' => 'Rechtliche Betreuung', 'vorgangsart' => AbrechnungService::VORGANGSART,
    'betreuterId' => $p->getId(), 'status' => 'Offen', 'betreuungBeginn' => '2025-01-01', 'abrechnungsvorlageId' => $vorlage->getId()]);
$abr = $t->create(AbrechnungService::class)->naechsteAbrechnung($rb->getId());

$zahlung = fn () => array_map(fn ($a) => [$a->get('status'), $a->get('dateEndDate')], iterator_to_array(
    $em->getRDBRepository('Task')->where(['parentType' => 'Case', 'parentId' => $rb->getId(), 'fristart' => AbrechnungService::FRISTART_ZAHLUNG])->find()));

$abr->set(['status' => 'Beantragt']);
$em->saveEntity($abr);
check('beantragt: noch keine Zahlungsaufgabe', $zahlung(), []);

$abr->set(['status' => 'Festgesetzt', 'festgesetztAm' => '2026-03-02']);
$em->saveEntity($abr);
check('festgesetzt: Aufgabe 6 Wochen später', $zahlung(), [['Not Started', '2026-04-13']]);

$abr->set('description', 'nochmals gespeichert');
$em->saveEntity($abr);
check('erneut gespeichert: weiterhin eine', count($zahlung()), 1);

$abr->set(['status' => 'Bezahlt', 'bezahltAm' => '2026-03-20']);
$em->saveEntity($abr);
check('bezahlt: Aufgabe erledigt', $zahlung(), [['Completed', '2026-04-13']]);

$t->ende();
fertig();
