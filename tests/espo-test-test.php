<?php
/*
 * Tests für das Testgerüst (tests/lib/espo-test.php): Änderungen werden zurückgerollt, paperless bleibt unberührt.
 * Aufruf: php tests/espo-test-test.php   (EspoCRM unter ESPO_DIR, Standard ~/Sites/espocrm)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

// Eigene Verbindung, unabhängig von der Transaktion des Testgerüsts
$db = (include (getenv('ESPO_DIR') ?: getenv('HOME') . '/Sites/espocrm') . '/data/config-internal.php')['database'];
$pdo = new PDO("mysql:host={$db['host']};dbname={$db['dbname']}", $db['user'], $db['password']);
$paperlessVorher = $pdo->query("SELECT enabled FROM integration WHERE id = 'Paperless'")->fetchColumn();

$t = EspoTest::start();

$p = $t->person(['lastName' => 'Rollback']);
$id = $p->getId();
check('Person in der Transaktion vorhanden', $t->em()->getEntityById('Betreuter', $id) !== null, true);
check('außerhalb der Transaktion unsichtbar', $pdo->query("SELECT COUNT(*) FROM betreuter WHERE id = " . $pdo->quote($id))->fetchColumn(), 0);
check('paperless in der Transaktion aus', $t->create(\Espo\Modules\Betreuung\Tools\Paperless\Client::class)->isEnabled(), false);
$t->ende();

check('Rollback entfernt Person', $pdo->query("SELECT COUNT(*) FROM betreuter WHERE id = " . $pdo->quote($id))->fetchColumn(), 0);
check('paperless nach Test wie vorher', $pdo->query("SELECT enabled FROM integration WHERE id = 'Paperless'")->fetchColumn(), $paperlessVorher);

// Zurückgerollte Testdatensätze dürfen keine Nummern verbrauchen (Aktennummer, Vorgangsnummer)
$naechste = fn (string $tabelle) => (int) $pdo->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$tabelle'")->fetchColumn();
$hoechste = fn (string $tabelle, string $spalte) => (int) $pdo->query("SELECT COALESCE(MAX($spalte), 0) FROM `$tabelle`")->fetchColumn();
$pdo->query('ANALYZE TABLE betreuter, `case`')->fetchAll();
check('nächste Aktennummer schließt lückenlos an', $naechste('betreuter'), $hoechste('betreuter', 'aktennummer') + 1);
check('nächste Vorgangsnummer schließt lückenlos an', $naechste('case'), $hoechste('case', 'number') + 1);

fertig();
