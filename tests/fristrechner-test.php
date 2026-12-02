<?php
/*
 * Tests für den Fristrechner. Aufruf: php tests/fristrechner-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/../src/files/custom/Espo/Modules/Betreuung/Tools/Fristen/FristRechner.php';

use Espo\Modules\Betreuung\Tools\Fristen\FristRechner;

$r = new FristRechner();
$fail = 0;

$cases = [
    // Bescheid      Bekanntgabe    Fristende      Grund
    ['2026-11-03', '2026-11-07', '2026-12-07', null,                 'Bekanntgabe am Samstag wird nicht verschoben'],
    ['2026-12-27', '2026-12-31', '2027-02-01', 'Sonntag',            '31. → 31. Januar ist Sonntag'],
    ['2027-01-27', '2027-01-31', '2027-03-01', 'Sonntag',            '31.01. → Februar hat nur 28 Tage (Sonntag)'],
    ['2028-01-27', '2028-01-31', '2028-02-29', null,                 'Schaltjahr: 29.02.'],
    ['2027-02-22', '2027-02-26', '2027-03-30', 'Karfreitag',         'Karfreitag + Wochenende + Ostermontag'],
    ['2026-11-21', '2026-11-25', '2026-12-28', '1. Weihnachtstag',   'Weihnachten + Wochenende'],
    ['2028-08-30', '2028-09-03', '2028-10-04', 'Tag der Deutschen Einheit', '3. Oktober an einem Dienstag'],
];

foreach ($cases as [$bescheid, $bek, $ende, $grund, $label]) {
    $f = $r->widerspruchsfrist($bescheid);
    $ok = $f['bekanntgabe'] === $bek && $f['fristende'] === $ende && $f['verschoben'] === $grund;
    $fail += $ok ? 0 : 1;
    printf("%s %-48s Bescheid %s → Bekanntgabe %s → Fristende %s%s\n",
        $ok ? '✓' : '✗', $label, $bescheid, $f['bekanntgabe'], $f['fristende'],
        $ok ? '' : "  (erwartet $bek / $ende / " . var_export($grund, true) . ', erhalten ' . var_export($f['verschoben'], true) . ')');
}

$f = $r->widerspruchsfrist('2026-11-03');
$ok = $f['vorfrist'] === '2026-11-30';
$fail += $ok ? 0 : 1;
printf("%s Vorfrist 7 Tage vor Fristende: %s\n", $ok ? '✓' : '✗', $f['vorfrist']);

foreach ([
    '2026-04-03' => 'Karfreitag', '2026-04-06' => 'Ostermontag', '2026-05-14' => 'Christi Himmelfahrt',
    '2026-05-25' => 'Pfingstmontag', '2025-04-21' => 'Ostermontag', '2024-03-29' => 'Karfreitag',
    '2026-06-04' => null, // Fronleichnam: nur Landesfeiertag
] as $date => $expected) {
    $got = $r->feiertag(new DateTimeImmutable($date));
    $ok = $got === $expected;
    $fail += $ok ? 0 : 1;
    printf("%s Feiertag %s: %s\n", $ok ? '✓' : '✗', $date, var_export($got, true));
}

// Monatsrechnung mit Monatsende-Kappung (Berichtsfristen)
foreach ([['2026-01-31', 1, '2026-02-28'], ['2028-01-31', 1, '2028-02-29'], ['2026-03-31', -1, '2026-02-28'],
          ['2026-05-15', 12, '2027-05-15'], ['2031-06-10', -3, '2031-03-10']] as [$von, $monate, $soll]) {
    $got = $r->plusMonate($von, $monate);
    $ok = $got === $soll;
    $fail += $ok ? 0 : 1;
    printf("%s plusMonate(%s, %d): %s%s\n", $ok ? '✓' : '✗', $von, $monate, $got, $ok ? '' : " (erwartet $soll)");
}

echo $fail ? "\n$fail Fehler\n" : "\nAlle Tests bestanden.\n";
exit($fail ? 1 : 0);
