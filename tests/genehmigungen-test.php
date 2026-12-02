<?php
/*
 * Tests: Genehmigungen des Betreuungsgerichts mit Gültigkeit und Aufgabe „Verlängerung prüfen“ vor Ablauf.
 * Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/genehmigungen-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

$t = EspoTest::start();
$em = $t->em();
$m = (new ReflectionProperty($t, 'app'))->getValue($t)->getContainer()->get('metadata');

$p = $t->person(['lastName' => 'Genehmigung']);
$aufgaben = fn ($g) => array_map(fn ($a) => [$a->get('status'), $a->get('dateEndDate')], iterator_to_array(
    $em->getRDBRepository('Task')->where(['genehmigungId' => $g->getId()])->order('createdAt')->find()));

// Beantragt, noch ohne Gültigkeit: keine Aufgabe
$g = $em->createEntity('BetreuungGenehmigung', ['art' => 'Unterbringung (§ 1831 Abs. 1 BGB)', 'status' => 'Beantragt',
    'betreuterId' => $p->getId(), 'beantragtAm' => '2026-11-20']);
check('Name aus Art und Person', $em->getEntityById('BetreuungGenehmigung', $g->getId())->get('name'), 'Unterbringung (§ 1831 Abs. 1 BGB) – Test Genehmigung');
check('beantragt: keine Aufgabe', $aufgaben($g), []);

// Erteilt bis 30.06.2027 → Aufgabe 6 Wochen vorher, an der Person
$g->set(['status' => 'Erteilt', 'erteiltAm' => '2026-12-01', 'gueltigBis' => '2027-06-30']);
$em->saveEntity($g);
check('erteilt: Aufgabe 6 Wochen vor Ablauf', $aufgaben($g), [['Not Started', '2027-05-19']]);
$a = $em->getRDBRepository('Task')->where(['genehmigungId' => $g->getId()])->findOne();
check('Aufgabe: Art und Person', [$a->get('fristart'), $a->get('betreuterId')], ['Genehmigung beantragen', $p->getId()]);

// Gültigkeit verlängert → dieselbe Aufgabe verschoben
$g->set('gueltigBis', '2027-09-30');
$em->saveEntity($g);
check('verlängert: Aufgabe verschoben', $aufgaben($g), [['Not Started', '2027-08-19']]);

// Beendet → offene Aufgabe abgebrochen
$g->set('status', 'Beendet');
$em->saveEntity($g);
check('beendet: Aufgabe abgebrochen', $aufgaben($g), [['Canceled', '2027-08-19']]);

// Einstweilige Anordnung: eine Woche Vorlauf, am Vorgang
$v = $em->createEntity('Case', ['name' => 'Klinik', 'vorgangsart' => 'Aufenthalt und Unterbringung', 'betreuterId' => $p->getId(), 'status' => 'Offen']);
$e = $em->createEntity('BetreuungGenehmigung', ['art' => 'Unterbringung (§ 1831 Abs. 1 BGB)', 'status' => 'Erteilt', 'einstweilig' => true,
    'betreuterId' => $p->getId(), 'vorgangId' => $v->getId(), 'erteiltAm' => '2026-12-04', 'gueltigBis' => '2027-01-15']);
check('einstweilig: Aufgabe eine Woche vorher', $aufgaben($e), [['Not Started', '2027-01-08']]);
check('einstweilig: am Vorgang', $em->getRDBRepository('Task')->where(['genehmigungId' => $e->getId()])->findOne()->get('parentId'), $v->getId());

// Aufgabenart umbenannt
$arten = $m->get('entityDefs.Task.fields.fristart.options');
check('Aufgabenart „Genehmigung beantragen“', in_array('Genehmigung beantragen', $arten, true), true);
check('„Genehmigung Betreuungsgericht“ entfernt', in_array('Genehmigung Betreuungsgericht', $arten, true), false);

$t->ende();
fertig();
