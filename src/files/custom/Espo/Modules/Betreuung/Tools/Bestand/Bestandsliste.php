<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Bestand;

use Espo\Core\Acl;
use Espo\Modules\Betreuung\Tools\Adressbuch\Organisation;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\EntityManager;

/**
 * Bestandslisten der vom Büro geführten Betreuungen (Mitwirkungspflichten gegenüber der Stammbehörde, BtOG): zu einem
 * Stichtag oder für einen Zeitraum, mit Aktennummer, Aktenzeichen, Amtsgericht, Beginn und Ende – ohne Namen
 * (Datensparsamkeit). Beginn ist die eigene Bestellung (Vorgang „Rechtliche Betreuung“: „Eigene Bestellung ab“, sonst
 * „Betreuung wirksam seit“, sonst „Bestellt am“ der Person), Ende „Betreuung/Amt endet am“. Enthalten sind die Akten,
 * die der Benutzer lesen darf (Büro/Verwaltung: alle).
 */
class Bestandsliste
{
    public function __construct(
        private EntityManager $entityManager,
        private Organisation $organisation,
        private Acl $acl,
    ) {}

    /**
     * @return list<array{aktennummer: string, aktenzeichen: string, amtsgericht: string, beginn: string, ende: ?string}>
     */
    public function stichtag(string $tag): array
    {
        return $this->filter(fn (array $z) => $z['beginn'] <= $tag && (!$z['ende'] || $z['ende'] >= $tag));
    }

    /**
     * @return list<array{aktennummer: string, aktenzeichen: string, amtsgericht: string, beginn: string, ende: ?string}>
     */
    public function zeitraum(string $von, string $bis): array
    {
        return $this->filter(fn (array $z) => $z['beginn'] <= $bis && (!$z['ende'] || $z['ende'] >= $von));
    }

    /**
     * @param list<array<string, ?string>> $zeilen
     */
    public function csv(array $zeilen): string
    {
        $datum = fn (?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
        $wert = fn (string $s) => preg_match('/[;"\n]/', $s) ? '"' . str_replace('"', '""', $s) . '"' : $s;
        $out = ['Aktennummer;Aktenzeichen;Amtsgericht;Beginn;Ende'];

        foreach ($zeilen as $z) {
            $out[] = implode(';', array_map($wert, [(string) $z['aktennummer'], $z['aktenzeichen'], $z['amtsgericht'],
                $datum($z['beginn']), $datum($z['ende'])]));
        }

        return implode("\n", $out) . "\n";
    }

    /**
     * @param callable(array): bool $passt
     * @return list<array{aktennummer: string, aktenzeichen: string, amtsgericht: string, beginn: string, ende: ?string}>
     */
    private function filter(callable $passt): array
    {
        $zeilen = array_values(array_filter($this->alle(), $passt));
        usort($zeilen, fn ($a, $b) => [$a['beginn'], $a['aktenzeichen']] <=> [$b['beginn'], $b['aktenzeichen']]);

        return $zeilen;
    }

    private function alle(): array
    {
        $zeilen = [];
        $gerichte = [];

        foreach ($this->entityManager->getRDBRepository('Betreuter')->find() as $p) {
            if (!$this->acl->checkEntityRead($p)) {
                continue;
            }

            $rb = $this->entityManager->getRDBRepository('Case')
                ->where(['betreuterId' => $p->getId(), 'vorgangsart' => AbrechnungService::VORGANGSART])
                ->findOne();
            $beginn = $rb?->get('abrechnungAb') ?: ($rb?->get('betreuungBeginn') ?: $p->get('bestellungsdatum'));

            if (!$beginn) {
                continue;
            }

            $gid = (string) $p->get('betreuungsgerichtId');

            if ($gid !== '' && !isset($gerichte[$gid])) {
                $g = $this->entityManager->getEntityById('Account', $gid);
                $gerichte[$gid] = $g ? (string) $this->organisation->wurzel($g)->get('name') : '';
            }

            $zeilen[] = [
                'aktennummer' => (string) $p->get('aktennummer'),
                'aktenzeichen' => (string) $p->get('aktenzeichen'),
                'amtsgericht' => $gerichte[$gid] ?? '',
                'beginn' => $beginn,
                'ende' => $rb?->get('betreuungEnde') ?: null,
            ];
        }

        return $zeilen;
    }
}
