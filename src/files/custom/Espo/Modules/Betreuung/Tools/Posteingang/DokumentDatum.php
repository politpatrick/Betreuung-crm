<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Posteingang;

/**
 * Findet das Datum eines Schreibens im erkannten Text.
 *
 * paperless nimmt beim Einlesen das erste Datum im Text; das ist oft ein Geburtsdatum oder
 * „Ihr Schreiben vom …“. Hier zählt: „Datum: …“ vor „Ort, den …“ vor einem beliebigen Datum;
 * Geburtsdaten, künftige Daten und Bezüge („vom“, „bis“) fallen zurück oder heraus.
 */
class DokumentDatum
{
    private const SCAN_LENGTH = 3000;

    private const MONATE = [
        'januar' => 1, 'jänner' => 1, 'februar' => 2, 'märz' => 3, 'maerz' => 3, 'april' => 4,
        'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9, 'oktober' => 10,
        'november' => 11, 'dezember' => 12,
    ];

    /**
     * @param ?string $today Y-m-d, für Tests
     * @return ?string Y-m-d
     */
    public function find(string $text, ?string $today = null): ?string
    {
        $today ??= date('Y-m-d');
        $text = mb_substr($text, 0, self::SCAN_LENGTH);
        $monate = implode('|', array_keys(self::MONATE));

        preg_match_all(
            '/(?<!\d)(\d{1,2})\.\s?(?:(\d{1,2})\.\s?(\d{4}|\d{2})|\s*(' . $monate . ')\s+(\d{4}))(?!\d)/iu',
            $text,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        $best = null;
        $bestScore = PHP_INT_MIN;

        foreach ($matches as $m) {
            $date = $this->toDate($m, $today);

            if (!$date) {
                continue;
            }

            // Offsets sind Bytes; mb_strcut schneidet nicht mitten in einem Umlaut.
            $score = $this->score(mb_strcut($text, max(0, $m[0][1] - 40), min(40, $m[0][1])));

            if ($score !== null && $score > $bestScore) {
                $best = $date;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * @param array<int, array{string, int}> $m
     */
    private function toDate(array $m, string $today): ?string
    {
        $day = (int) $m[1][0];

        if (!empty($m[4][0])) {
            $month = self::MONATE[mb_strtolower($m[4][0])];
            $year = (int) $m[5][0];
        } else {
            $month = (int) $m[2][0];
            $year = (int) $m[3][0];

            if ($year < 100) {
                $year += $year <= (int) substr($today, 2, 2) ? 2000 : 1900;
            }
        }

        if ($year < 1990 || !checkdate($month, $day, $year)) {
            return null;
        }

        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

        return $date <= $today ? $date : null;
    }

    /**
     * @param string $before Text unmittelbar vor dem Datum
     * @return ?int null = kein Schreibdatum
     */
    private function score(string $before): ?int
    {
        $before = mb_strtolower($before);

        if (preg_match('/(geb\.|geboren|geburtsdatum)[^\d]{0,15}$/u', $before)) {
            return null;
        }

        if (preg_match('/datum\s*:?\s*$/u', $before)) {
            return 3;
        }

        if (preg_match('/\p{L}{3,}\s*,\s*(den\s+)?$/u', $before)) {
            return 2;
        }

        if (preg_match('/\b(vom|seit|ab|bis|zum)\s*$/u', $before)) {
            return -1;
        }

        return 0;
    }
}
