<?php
/*
 * Tests: Bestandslisten der geführten Betreuungen zu einem Stichtag und für einen Zeitraum (Mitwirkungspflichten).
 * Gegen EspoCRM, alles wird zurückgerollt. Aufruf: php tests/bestandsliste-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/lib/espo-test.php';

use Espo\Modules\Betreuung\Tools\Bestand\Bestandsliste;

$t = EspoTest::start();
$em = $t->em();

$gericht = $em->createEntity('Account', ['name' => 'Amtsgericht Teststadt']);
$einheit = $em->createEntity('Account', ['name' => 'Betreuungsgericht', 'uebergeordnetId' => $gericht->getId()]);
$fall = function (string $name, string $az, string $beginn, ?string $ende, ?string $eigeneAb = null) use ($t, $em, $einheit) {
    $p = $t->person(['lastName' => $name, 'aktenzeichen' => $az, 'betreuungsgerichtId' => $einheit->getId(), 'fristenAngelegt' => true]);
    $em->createEntity('Case', ['name' => 'Rechtliche Betreuung', 'vorgangsart' => 'Rechtliche Betreuung', 'betreuterId' => $p->getId(),
        'status' => 'Offen', 'betreuungBeginn' => $beginn, 'abrechnungAb' => $eigeneAb, 'betreuungEnde' => $ende]);

    return $p;
};
$fall('Laufend', 'XVII 1/24', '2024-02-01', null);
$fall('Endet Juli', 'XVII 2/25', '2025-05-10', '2026-07-15');
$fall('Beginnt Juli', 'XVII 3/26', '2026-07-01', null);
$fall('Endete 2025', 'XVII 4/23', '2023-01-01', '2025-12-31');
$fall('Übernommen', 'XVII 5/20', '2020-03-01', null, '2026-03-15');

$liste = $t->create(Bestandsliste::class);
// Testfälle aus der Liste (die Instanz kann weitere Akten enthalten), sortiert nach Aktenzeichen
$az = function (array $zeilen): array {
    $r = array_values(array_filter(array_column($zeilen, 'aktenzeichen'), fn ($a) => (bool) preg_match('#^XVII [1-5]/2[0-6]$#', $a)));
    sort($r);

    return $r;
};

$stichtag = $liste->stichtag('2026-06-30');
check('Stichtag 30.06.2026', $az($stichtag), ['XVII 1/24', 'XVII 2/25', 'XVII 5/20']);
$beginne = array_column($stichtag, 'beginn');
$sortiert = $beginne;
sort($sortiert);
check('sortiert nach Beginn', $beginne, $sortiert);
$zeile = array_values(array_filter($stichtag, fn ($z) => $z['aktenzeichen'] === 'XVII 5/20'))[0];
check('Beginn = eigene Bestellung', $zeile['beginn'], '2026-03-15');
check('Amtsgericht = Organisation des Betreuungsgerichts', $zeile['amtsgericht'], 'Amtsgericht Teststadt');
check('keine Namen in der Liste', array_key_exists('name', $zeile), false);

check('Zeitraum 2025', $az($liste->zeitraum('2025-01-01', '2025-12-31')), ['XVII 1/24', 'XVII 2/25', 'XVII 4/23']);
check('Zeitraum 2. Halbjahr 2026', $az($liste->zeitraum('2026-07-01', '2026-12-31')), ['XVII 1/24', 'XVII 2/25', 'XVII 3/26', 'XVII 5/20']);
$ende = array_values(array_filter($liste->zeitraum('2026-07-01', '2026-12-31'), fn ($z) => $z['aktenzeichen'] === 'XVII 2/25'))[0];
check('Ende in der Zeitraumliste', $ende['ende'], '2026-07-15');

check('CSV mit Kopfzeile', explode("\n", $liste->csv($liste->stichtag('2026-06-30')))[0], 'Aktennummer;Aktenzeichen;Amtsgericht;Beginn;Ende');

$t->ende();
fertig();
