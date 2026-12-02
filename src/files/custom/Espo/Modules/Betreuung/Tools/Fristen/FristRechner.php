<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Fristen;

use DateTimeImmutable;

/**
 * Widerspruchsfrist gegen einen per Post übermittelten Bescheid (Sozialrecht):
 *
 *  1. Bekanntgabe: vierter Tag nach Aufgabe zur Post (§ 37 Abs. 2 SGB X).
 *     Als Aufgabe zur Post wird das Bescheiddatum angenommen.
 *  2. Frist: ein Monat ab Bekanntgabe (§ 84 Abs. 1 SGG), Ende am Tag gleicher Zahl
 *     im Folgemonat, fehlt dieser, am Monatsende (§ 64 Abs. 2 SGG).
 *  3. Fällt das Ende auf Samstag, Sonntag oder einen gesetzlichen Feiertag, endet die
 *     Frist am nächsten Werktag (§ 64 Abs. 3 SGG). Berücksichtigt werden nur die
 *     bundesweiten Feiertage – Landesfeiertage verlängern die Frist ggf. weiter,
 *     die Berechnung bleibt damit auf der sicheren (früheren) Seite.
 *
 * Die Bekanntgabe selbst wird bewusst NICHT auf einen Werktag verschoben: Das ergibt
 * im Zweifel die frühere, also vorsichtigere Frist.
 */
class FristRechner
{
    public const BEKANNTGABE_TAGE = 4;
    public const VORFRIST_TAGE = 7;

    /**
     * @return array{bescheid: string, bekanntgabe: string, fristende: string, vorfrist: string, verschoben: ?string}
     */
    public function widerspruchsfrist(string $bescheidDatum): array
    {
        $bescheid = new DateTimeImmutable(substr($bescheidDatum, 0, 10));
        $bekanntgabe = $bescheid->modify('+' . self::BEKANNTGABE_TAGE . ' days');

        $ende = $this->addMonthsClamped($bekanntgabe);
        $verschoben = null;

        while (!$this->isWerktag($ende)) {
            $verschoben ??= $this->reason($ende);
            $ende = $ende->modify('+1 day');
        }

        $vorfrist = $ende->modify('-' . self::VORFRIST_TAGE . ' days');

        return [
            'bescheid' => $bescheid->format('Y-m-d'),
            'bekanntgabe' => $bekanntgabe->format('Y-m-d'),
            'fristende' => $ende->format('Y-m-d'),
            'vorfrist' => $vorfrist->format('Y-m-d'),
            'verschoben' => $verschoben,
        ];
    }

    public function isWerktag(DateTimeImmutable $date): bool
    {
        return (int) $date->format('N') <= 5 && !$this->feiertag($date);
    }

    /**
     * Bundesweite gesetzliche Feiertage.
     */
    public function feiertag(DateTimeImmutable $date): ?string
    {
        $year = (int) $date->format('Y');
        $md = $date->format('m-d');

        $fixed = [
            '01-01' => 'Neujahr',
            '05-01' => 'Tag der Arbeit',
            '10-03' => 'Tag der Deutschen Einheit',
            '12-25' => '1. Weihnachtstag',
            '12-26' => '2. Weihnachtstag',
        ];

        if (isset($fixed[$md])) {
            return $fixed[$md];
        }

        $easter = $this->easterSunday($year);
        $movable = [
            '-2' => 'Karfreitag',
            '+1' => 'Ostermontag',
            '+39' => 'Christi Himmelfahrt',
            '+50' => 'Pfingstmontag',
        ];

        foreach ($movable as $offset => $name) {
            if ($easter->modify("$offset days")->format('m-d') === $md) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Datum (Y-m-d) plus bzw. minus Monate; gleicher Tag, in kürzeren Monaten der letzte (31.01. + 1 Monat = 28./29.02.).
     */
    public function plusMonate(string $datum, int $monate): string
    {
        return $this->addMonthsClamped(new DateTimeImmutable($datum), $monate)->format('Y-m-d');
    }

    /**
     * Same day number $months later (or earlier); if that month is shorter, its last day.
     */
    private function addMonthsClamped(DateTimeImmutable $date, int $months = 1): DateTimeImmutable
    {
        $first = $date->modify('first day of this month')->modify(sprintf('%+d months', $months));
        $day = min((int) $date->format('j'), (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }

    private function reason(DateTimeImmutable $date): string
    {
        return $this->feiertag($date) ?? ((int) $date->format('N') === 6 ? 'Samstag' : 'Sonntag');
    }

    /**
     * Gregorian Easter Sunday (anonymous algorithm), no calendar extension needed.
     */
    private function easterSunday(int $y): DateTimeImmutable
    {
        $a = $y % 19;
        $b = intdiv($y, 100);
        $c = $y % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $month, $day));
    }
}
