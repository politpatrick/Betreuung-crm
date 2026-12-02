<?php
/*
 * Tests: persönliche Kontakte (Termine und Anrufe mit der betreuten Person) und „Letzter persönlicher Kontakt“.
 * Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/kontakte-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

$t = EspoTest::start();
$em = $t->em();
$letzter = fn ($p) => $em->getEntityById('Betreuter', $p->getId())->get('letzterKontakt');

$p = $t->person(['lastName' => 'Kontakt']);
check('ohne Kontakt: leer', $letzter($p), null);

// Hausbesuch (Termin, stattgefunden) an der Person
$besuch = $em->createEntity('Meeting', ['name' => 'Hausbesuch', 'status' => 'Held', 'kontaktart' => 'Hausbesuch',
    'dateStart' => '2026-10-01 08:00:00', 'dateEnd' => '2026-10-01 09:00:00', 'parentType' => 'Betreuter', 'parentId' => $p->getId()]);
check('Hausbesuch zählt', $letzter($p), '2026-10-01');
check('Kontaktart gespeichert', $em->getEntityById('Meeting', $besuch->getId())->get('kontaktart'), 'Hausbesuch');

// Anruf am Vorgang der Person zählt auch (jede Kontaktart setzt zurück)
$vorgang = $em->createEntity('Case', ['name' => 'Wohnen', 'vorgangsart' => 'Wohnen', 'betreuterId' => $p->getId(), 'status' => 'Offen']);
$anruf = $em->createEntity('Call', ['name' => 'Telefonat', 'status' => 'Held', 'dateStart' => '2026-11-15 13:00:00',
    'dateEnd' => '2026-11-15 13:10:00', 'parentType' => 'Case', 'parentId' => $vorgang->getId()]);
check('Anruf am Vorgang zählt', $letzter($p), '2026-11-15');

// Geplant zählt nicht
$em->createEntity('Meeting', ['name' => 'Termin geplant', 'status' => 'Planned', 'dateStart' => '2026-12-20 09:00:00',
    'dateEnd' => '2026-12-20 10:00:00', 'parentType' => 'Betreuter', 'parentId' => $p->getId()]);
check('geplanter Termin zählt nicht', $letzter($p), '2026-11-15');

// Gelöscht: wieder der vorherige
$em->removeEntity($anruf);
check('Anruf gelöscht: vorheriger Kontakt', $letzter($p), '2026-10-01');

// Termin auf andere Person umgehängt: beide aktualisiert
$q = $t->person(['lastName' => 'Andere']);
$besuch->set(['parentType' => 'Betreuter', 'parentId' => $q->getId()]);
$em->saveEntity($besuch);
check('umgehängt: alte Person ohne Kontakt', $letzter($p), null);
check('umgehängt: neue Person mit Kontakt', $letzter($q), '2026-10-01');

$t->ende();
fertig();
