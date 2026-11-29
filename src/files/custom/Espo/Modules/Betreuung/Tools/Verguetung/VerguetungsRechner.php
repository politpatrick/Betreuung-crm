<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Verguetung;

use DateTimeImmutable;

/**
 * Betreuervergütung nach VBVG in der ab 1.1.2026 geltenden Fassung (BGBl. 2025 I Nr. 109)
 * und Aufwandspauschale für Ehrenamtliche (§ 1878 BGB).
 *
 * Beruflich (§§ 8, 9 VBVG):
 *  - Abrechnungsmonate laufen ab Betreuungsbeginn: Monat n endet am Tag gleicher Zahl n Monate
 *    später, fehlt dieser, am Monatsletzten (§ 9 Abs. 2 VBVG, §§ 187 Abs. 1, 188 Abs. 2 und 3 BGB).
 *  - Pauschale nach Stufe, Dauer (Monat 1–12 / ab 13), Aufenthalt (stationär / andere Wohnform)
 *    und Vermögensstatus. Aufenthalt und Vermögen zählen am Ende des Abrechnungsmonats (§ 9 Abs. 4).
 *  - Beginn oder Ende des eigenen Amts innerhalb eines Monats: zeitanteilig nach Tagen,
 *    Monat = 30 Tage (§ 9 Abs. 4 Satz 3 VBVG, § 191 BGB).
 *  - Monate, die vor dem 1.1.2026 begonnen haben, richten sich nach altem Recht (§ 19 VBVG) und
 *    werden hier nicht berechnet.
 *  - Abrechnung nach je drei Monaten (§ 14), Erlöschen nach 15 Monaten (§ 15 Abs. 3).
 *
 * Ehrenamtlich (§ 1878 BGB): jährlich, erstmals ein Jahr nach Bestellung; bei Amtsende anteilig
 * nach Monaten, ein angefangener Monat zählt voll; Erlöschen sechs Monate nach Ablauf des
 * Kalenderjahres, in dem der Anspruch entstanden ist.
 */
class VerguetungsRechner
{
    public const NEUES_RECHT_AB = '2026-01-01';
    public const MONATE_JE_ABRECHNUNG = 3;
    public const AUSSCHLUSS_MONATE = 15;

    /** Schlüssel der acht Pauschalen einer Vergütungsstufe, in der Reihenfolge der Anlage zum VBVG. */
    public const PAUSCHALEN = [
        'nichtMittellos.stationaer.erste12', 'nichtMittellos.stationaer.ab13',
        'nichtMittellos.andere.erste12', 'nichtMittellos.andere.ab13',
        'mittellos.stationaer.erste12', 'mittellos.stationaer.ab13',
        'mittellos.andere.erste12', 'mittellos.andere.ab13',
    ];

    public function monatsEnde(string $beginn, int $n): string
    {
        return $this->addMonthsClamped(new DateTimeImmutable($beginn), $n)->format('Y-m-d');
    }

    public function monatsBeginn(string $beginn, int $n): string
    {
        $vorher = $n <= 1 ? new DateTimeImmutable($beginn) : new DateTimeImmutable($this->monatsEnde($beginn, $n - 1));

        return $vorher->modify('+1 day')->format('Y-m-d');
    }

    /**
     * Nummer des Abrechnungsmonats, in den ein Datum fällt (Beginntag zählt zu Monat 1).
     */
    public function monatNr(string $beginn, string $datum): int
    {
        $n = max(1, (int) floor($this->monthsBetween($beginn, $datum)));

        while ($n > 1 && $this->monatsEnde($beginn, $n - 1) >= $datum) {
            $n--;
        }

        while ($this->monatsEnde($beginn, $n) < $datum) {
            $n++;
        }

        return $n;
    }

    /**
     * Erster Monat, den dieser Betreuer nach neuem Recht abrechnen kann.
     */
    public function ersterMonat(string $beginn, ?string $abrechnungAb): int
    {
        $n = $this->monatNr($beginn, max($beginn, $abrechnungAb ?: $beginn));

        while ($this->monatsBeginn($beginn, $n) < self::NEUES_RECHT_AB) {
            $n++;
        }

        return $n;
    }

    /**
     * Letzter Monat des Amts (Monat, in den das Ende fällt), null = läuft.
     */
    public function letzterMonat(string $beginn, ?string $ende): ?int
    {
        return $ende ? $this->monatNr($beginn, $ende) : null;
    }

    /**
     * Abrechnungszeiträume zu je drei Monaten ab dem ersten abrechenbaren Monat, die bis $stichtag
     * vollständig abgelaufen sind (beim Amtsende auch der verkürzte letzte).
     *
     * @return list<array{monatVon: int, monatBis: int, von: string, bis: string}>
     */
    public function zeitraeume(string $beginn, ?string $abrechnungAb, ?string $ende, string $stichtag): array
    {
        $out = [];
        $letzter = $this->letzterMonat($beginn, $ende);

        for ($von = $this->ersterMonat($beginn, $abrechnungAb); $letzter === null || $von <= $letzter; $von += self::MONATE_JE_ABRECHNUNG) {
            $bisMonat = $von + self::MONATE_JE_ABRECHNUNG - 1;

            if ($letzter !== null) {
                $bisMonat = min($bisMonat, $letzter);
            }

            $bis = $this->monatsEnde($beginn, $bisMonat);

            if ($letzter !== null && $bisMonat === $letzter) {
                $bis = min($bis, $ende);
            }

            if ($bis > $stichtag) {
                break;
            }

            $out[] = ['monatVon' => $von, 'monatBis' => $bisMonat, 'von' => $this->monatsBeginn($beginn, $von), 'bis' => $bis];
        }

        return $out;
    }

    /**
     * Positionen einer beruflichen Abrechnung (je Abrechnungsmonat eine Zeile).
     *
     * @param array<string, float|int|string|null> $pauschalen Schlüssel aus PAUSCHALEN
     * @param array<int, array{stationaer?: ?bool, mittellos?: ?bool}> $status je Monatsnummer, Stand Monatsende
     * @return list<array<string, mixed>>
     */
    public function positionen(
        string $beginn,
        ?string $abrechnungAb,
        ?string $ende,
        int $monatVon,
        int $monatBis,
        int $stufe,
        array $pauschalen,
        array $status
    ): array {
        $amtAb = (new DateTimeImmutable(max($beginn, $abrechnungAb ?: $beginn)))->modify('+1 day')->format('Y-m-d');
        $rows = [];

        for ($n = $monatVon; $n <= $monatBis; $n++) {
            $von = $this->monatsBeginn($beginn, $n);
            $bis = $this->monatsEnde($beginn, $n);
            $tatVon = max($von, $amtAb);
            $tatBis = $ende ? min($bis, $ende) : $bis;
            $stationaer = $status[$n]['stationaer'] ?? null;
            $mittellos = $status[$n]['mittellos'] ?? null;

            $row = [
                'monat' => $n,
                'von' => $tatVon,
                'bis' => $tatBis,
                'dauer' => $n <= 12 ? 'erste12' : 'ab13',
                'stationaer' => $stationaer,
                'mittellos' => $mittellos,
                'tage' => null,
                'nr' => null,
                'pauschale' => null,
                'betrag' => null,
                'zahlung' => null,
                'hinweis' => null,
            ];

            if ($von < self::NEUES_RECHT_AB) {
                $row['hinweis'] = 'Monat beginnt vor 2026: altes Recht (§ 19 VBVG), hier nicht berechnet';
                $rows[] = $row;
                continue;
            }

            if ($tatVon > $tatBis) {
                continue; // außerhalb des eigenen Amts
            }

            if ($stationaer === null || $mittellos === null) {
                $row['hinweis'] = 'Aufenthalt und Vermögensstatus am Monatsende angeben';
                $rows[] = $row;
                continue;
            }

            $key = ($mittellos ? 'mittellos' : 'nichtMittellos') . '.' . ($stationaer ? 'stationaer' : 'andere') . '.' . $row['dauer'];
            $pauschale = (float) ($pauschalen[$key] ?? 0);
            $voll = $tatVon === $von && $tatBis === $bis;

            if (!$voll) {
                $row['tage'] = min(30, $this->days($tatVon, $tatBis));
                $row['hinweis'] = "zeitanteilig: {$row['tage']}/30 Tage (§ 9 Abs. 4 VBVG, § 191 BGB)";
            }

            $row['nr'] = $stufe . '.' . ($mittellos ? 2 : 1) . '.' . ($stationaer ? 1 : 2) . '.' . ($n <= 12 ? 1 : 2);
            $row['pauschale'] = $pauschale;
            $row['betrag'] = round($voll ? $pauschale : $pauschale * $row['tage'] / 30, 2);
            $row['zahlung'] = $mittellos ? 'Staatskasse' : 'Betreute Person';

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Ausschlussfrist eines beruflichen Vergütungsanspruchs: 15 Monate nach Ablauf des Monats.
     */
    public function ausschlussfrist(string $monatsEnde): string
    {
        return $this->addMonthsClamped(new DateTimeImmutable($monatsEnde), self::AUSSCHLUSS_MONATE)->format('Y-m-d');
    }

    /**
     * Betreuungsjahre für die Aufwandspauschale, die bis $stichtag fällig geworden sind.
     *
     * @return list<array{jahr: int, von: string, bis: string}>
     */
    public function betreuungsjahre(string $bestellung, ?string $ende, string $stichtag): array
    {
        $out = [];

        for ($k = 1; ; $k++) {
            $von = $k === 1 ? $bestellung : $this->addYearsClamped($bestellung, $k - 1);
            $bis = $this->addYearsClamped($bestellung, $k);

            if ($ende && $ende < $bis) {
                $bis = $ende;
            }

            if ($bis > $stichtag || ($ende && $von >= $ende)) {
                break;
            }

            $out[] = ['jahr' => $k, 'von' => (new DateTimeImmutable($von))->modify('+1 day')->format('Y-m-d'), 'bis' => $bis];

            if ($ende && $bis === $ende) {
                break;
            }
        }

        return $out;
    }

    /**
     * Aufwandspauschale für ein Betreuungsjahr (§ 1878 BGB).
     *
     * @return array<string, mixed>
     */
    public function aufwandspauschale(string $bestellung, int $jahr, ?string $ende, float $jahresbetrag, ?bool $mittellos): array
    {
        $anker = $jahr === 1 ? $bestellung : $this->addYearsClamped($bestellung, $jahr - 1);
        $bis = $this->addYearsClamped($bestellung, $jahr);
        $monate = 12;

        if ($ende && $ende < $bis) {
            // angefangener Monat zählt voll
            for ($monate = 1; $this->addMonthsClamped(new DateTimeImmutable($anker), $monate)->format('Y-m-d') < $ende; $monate++);
            $bis = $ende;
        }

        return [
            'jahr' => $jahr,
            'von' => (new DateTimeImmutable($anker))->modify('+1 day')->format('Y-m-d'),
            'bis' => $bis,
            'monate' => $monate,
            'mittellos' => $mittellos,
            'pauschale' => $jahresbetrag,
            'betrag' => round($jahresbetrag * $monate / 12, 2),
            'zahlung' => $mittellos === null ? null : ($mittellos ? 'Staatskasse' : 'Betreute Person'),
            'hinweis' => $monate < 12 ? "anteilig: $monate/12 Monate (§ 1878 Abs. 3 BGB)" : null,
        ];
    }

    /**
     * Erlöschen der Aufwandspauschale: sechs Monate nach Ablauf des Kalenderjahres der Entstehung.
     */
    public function ausschlussfristAufwand(string $entstanden): string
    {
        return ((int) substr($entstanden, 0, 4) + 1) . '-06-30';
    }

    private function addMonthsClamped(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $y = (int) $date->format('Y');
        $m = (int) $date->format('n') + $months;
        $y += intdiv($m - 1, 12);
        $m = ($m - 1) % 12 + 1;
        $last = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');

        return $date->setDate($y, $m, min((int) $date->format('j'), $last));
    }

    private function addYearsClamped(string $date, int $years): string
    {
        return $this->addMonthsClamped(new DateTimeImmutable($date), 12 * $years)->format('Y-m-d');
    }

    private function monthsBetween(string $from, string $to): float
    {
        $a = new DateTimeImmutable($from);
        $b = new DateTimeImmutable($to);

        return ((int) $b->format('Y') - (int) $a->format('Y')) * 12 + (int) $b->format('n') - (int) $a->format('n');
    }

    /** Tage von–bis einschließlich. */
    private function days(string $von, string $bis): int
    {
        return (new DateTimeImmutable($von))->diff(new DateTimeImmutable($bis))->days + 1;
    }
}
