<?php
/*
 * Tests für die Erkennung des Dokumentdatums. Aufruf: php tests/dokumentdatum-test.php
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
require __DIR__ . '/../src/files/custom/Espo/Modules/Betreuung/Tools/Posteingang/DokumentDatum.php';

use Espo\Modules\Betreuung\Tools\Posteingang\DokumentDatum;

$d = new DokumentDatum();
$today = '2026-11-29';
$fail = 0;

$cases = [
    // Text                                                                        erwartet       Fall
    ['Jobcenter Köln Herrn Max Muster geb. 03.04.1961 Datum: 12.11.2026 Bescheid', '2026-11-12', 'Geburtsdatum vor „Datum:“'],
    ['Ihr Schreiben vom 01.10.2026 Köln, den 05.11.2026 Sehr geehrter Herr',      '2026-11-05', '„Ort, den“ schlägt „Ihr Schreiben vom“'],
    ['Bescheiddatum 07.11.26 Bewilligungszeitraum 01.12.2026 bis 30.11.2027',     '2026-11-07', 'zweistellige Jahreszahl, künftige Daten raus'],
    ['München, 3. November 2026 Betreff: Ihr Antrag',                             '2026-11-03', 'Monat ausgeschrieben'],
    ['Geburtsdatum: 12.05.1950 Antrag vom 02.09.2026',                            '2026-09-02', 'nur Bezugsdatum übrig'],
    ['Rechnung Nr. 4711 Leistungszeitraum 2026',                                  null,         'kein Datum'],
    ['Düsseldorf, den 31.02.2026 und Datum: 30.06.2026',                          '2026-06-30', 'ungültiges Datum übersprungen'],
    ['Straße 12. Größe 3.4.2025 Grüße',                                            '2025-04-03', 'Umlaute vor dem Datum'],
];

foreach ($cases as [$text, $expected, $label]) {
    $got = $d->find($text, $today);
    $ok = $got === $expected;
    $fail += $ok ? 0 : 1;
    printf("%s %-46s %s%s\n", $ok ? '✓' : '✗', $label, var_export($got, true),
        $ok ? '' : '  (erwartet ' . var_export($expected, true) . ')');
}

echo $fail ? "\n$fail Fehler\n" : "\nAlle Tests bestanden.\n";
exit($fail ? 1 : 0);
