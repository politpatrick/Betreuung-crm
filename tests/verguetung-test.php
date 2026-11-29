<?php
/*
 * Tests für den Vergütungsrechner (VBVG ab 2026, § 1878 BGB). Aufruf: php tests/verguetung-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/../src/files/custom/Espo/Modules/Betreuung/Tools/Verguetung/VerguetungsRechner.php';

use Espo\Modules\Betreuung\Tools\Verguetung\VerguetungsRechner;

$r = new VerguetungsRechner();
$fail = 0;

function check(string $label, mixed $got, mixed $expected): void
{
    global $fail;
    $ok = $got === $expected;
    $fail += $ok ? 0 : 1;
    printf("%s %-58s %s%s\n", $ok ? '✓' : '✗', $label, var_export($got, true),
        $ok ? '' : '  (erwartet ' . var_export($expected, true) . ')');
}

// Anlage VBVG, Stufe 1 und 2 (BGBl. 2025 I Nr. 109)
$stufe1 = array_combine(VerguetungsRechner::PAUSCHALEN, [233, 115, 325, 192, 208, 98, 247, 144]);
$stufe2 = array_combine(VerguetungsRechner::PAUSCHALEN, [305, 155, 427, 250, 275, 130, 324, 190]);
$alle = fn (bool $stationaer, bool $mittellos) => array_fill(1, 40, ['stationaer' => $stationaer, 'mittellos' => $mittellos]);
$summe = fn (array $rows) => round(array_sum(array_column($rows, 'betrag')), 2);

// Abrechnungsmonate (§ 9 Abs. 2 VBVG, §§ 187 Abs. 1, 188 Abs. 2/3 BGB)
check('Beginn 15.01.: Monat 1 endet 15.02.', $r->monatsEnde('2026-01-15', 1), '2026-02-15');
check('Beginn 15.01.: Monat 2 beginnt 16.02.', $r->monatsBeginn('2026-01-15', 2), '2026-02-16');
check('Beginn 31.01.: Monat 1 endet am Monatsletzten 28.02.', $r->monatsEnde('2026-01-31', 1), '2026-02-28');
check('Beginn 31.01.: Monat 2 endet 31.03.', $r->monatsEnde('2026-01-31', 2), '2026-03-31');
check('Beginntag gehört zu Monat 1', $r->monatNr('2026-01-15', '2026-01-15'), 1);
check('Letzter Tag von Monat 1', $r->monatNr('2026-01-15', '2026-02-15'), 1);
check('Erster Tag von Monat 2', $r->monatNr('2026-01-15', '2026-02-16'), 2);
check('Monat 13 nach Jahresfrist', $r->monatNr('2025-01-15', '2026-02-10'), 13);

// Altes Recht: Monate, die vor 2026 beginnen (§ 19 VBVG)
check('Beginn 10.06.2025: erster Monat nach neuem Recht', $r->ersterMonat('2025-06-10', null), 8);
check('… und der beginnt am 11.01.2026', $r->monatsBeginn('2025-06-10', 8), '2026-01-11');

$rows = $r->positionen('2025-06-10', null, null, 7, 9, 2, $stufe2, $alle(false, true));
check('Monat 7 (Beginn 11.12.2025) wird nicht berechnet', $rows[0]['betrag'], null);
check('Stufe 2, mittellos, andere Wohnform, Monat 8: Nr. 2.2.2.1', $rows[1]['nr'], '2.2.2.1');
check('… 324 €', $rows[1]['betrag'], 324.0);
check('… Staatskasse', $rows[1]['zahlung'], 'Staatskasse');

// Wechsel von Monat 12 zu 13
$rows = $r->positionen('2026-01-01', null, null, 11, 13, 1, $stufe1, $alle(false, false));
check('Stufe 1, nicht mittellos, andere Wohnform, Monate 11–13', $summe($rows), 842.0);
check('Monat 13: Nr. 1.1.2.2', $rows[2]['nr'], '1.1.2.2');

// Aufenthalt und Vermögen je Monat (Stand Monatsende)
$status = [4 => ['stationaer' => false, 'mittellos' => false], 5 => ['stationaer' => true, 'mittellos' => false], 6 => ['stationaer' => true, 'mittellos' => true]];
$rows = $r->positionen('2026-01-15', null, null, 4, 6, 2, $stufe2, $status);
check('Umzug ins Heim, dann mittellos: 427 + 305 + 275', $summe($rows), 1007.0);
check('… Monat 6 aus der Staatskasse, Monat 5 von der Person', [$rows[1]['zahlung'], $rows[2]['zahlung']], ['Betreute Person', 'Staatskasse']);

// Fehlende Angabe
$rows = $r->positionen('2026-01-15', null, null, 1, 1, 1, $stufe1, []);
check('Fehlender Status: kein Betrag', $rows[0]['betrag'], null);

// Zeitanteilig (§ 9 Abs. 4 Satz 3 VBVG, § 191 BGB)
$rows = $r->positionen('2026-01-15', null, '2026-03-01', 2, 2, 1, $stufe1, $alle(false, false));
check('Tod am 01.03.: Monat 2 vom 16.02. bis 01.03. = 14 Tage', $rows[0]['tage'], 14);
check('… 325 € × 14/30', $rows[0]['betrag'], 151.67);

$rows = $r->positionen('2024-05-20', '2026-03-05', null, 22, 22, 1, $stufe1, $alle(true, false));
check('Übernahme am 05.03.: Monat 22 ist der Übernahmemonat', $r->ersterMonat('2024-05-20', '2026-03-05'), 22);
check('… ab 06.03. bis 20.03. = 15 Tage', [$rows[0]['von'], $rows[0]['bis'], $rows[0]['tage']], ['2026-03-06', '2026-03-20', 15]);
check('… 115 € × 15/30 (stationär, ab 13. Monat)', $rows[0]['betrag'], 57.5);

$rows = $r->positionen('2026-01-30', null, null, 1, 1, 1, $stufe1, $alle(false, false));
check('Voller Monat mit 31 Tagen bleibt volle Pauschale', [$rows[0]['tage'], $rows[0]['betrag']], [null, 325.0]);

// Abrechnungszeiträume (§ 14 VBVG)
$z = $r->zeitraeume('2026-01-15', null, null, '2026-07-20');
check('Bis 20.07. abgelaufen: zwei Quartale', count($z), 2);
check('… zweites: Monate 4–6, 16.04.–15.07.', [$z[1]['monatVon'], $z[1]['monatBis'], $z[1]['von'], $z[1]['bis']], [4, 6, '2026-04-16', '2026-07-15']);
$z = $r->zeitraeume('2026-01-15', null, '2026-05-01', '2026-11-29');
check('Ende 01.05.: letzter Zeitraum nur Monat 4 bis 01.05.', [count($z), $z[1]['monatVon'], $z[1]['monatBis'], $z[1]['bis']], [2, 4, 4, '2026-05-01']);
check('Ausschlussfrist: 15 Monate nach Monatsende', $r->ausschlussfrist('2026-04-15'), '2027-07-15');

// Ehrenamt (§ 1878 BGB): 18 × 25 € = 450 €
$j = $r->betreuungsjahre('2025-03-10', null, '2026-11-29');
check('Bestellung 10.03.2025: ein Jahr fällig', [count($j), $j[0]['bis']], [1, '2026-03-10']);
$p = $r->aufwandspauschale('2025-03-10', 1, null, 450, true);
check('Volles Jahr: 450 € aus der Staatskasse', [$p['betrag'], $p['zahlung']], [450.0, 'Staatskasse']);
$p = $r->aufwandspauschale('2025-03-10', 2, '2026-06-15', 450, false);
check('Amtsende 15.06. im 2. Jahr: 4 angefangene Monate = 150 €', [$p['monate'], $p['betrag']], [4, 150.0]);
check('Erlöschen: 30.06. des Folgejahres', $r->ausschlussfristAufwand('2026-03-10'), '2027-06-30');

echo $fail ? "\n$fail Fehler\n" : "\nAlle Tests bestanden.\n";
exit($fail ? 1 : 0);
