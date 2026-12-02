<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Brief;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Utils\Config;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Platzhalter für Berichte nach § 1863 BGB: Berichtszeitraum (ab dem Tag nach dem letzten erledigten Anfangs- bzw.
 * Jahresbericht, sonst ab Bestellung, bis zum Stichtag), Stammdaten der Betreuung und Listen aus der Akte –
 * persönliche Kontakte, offene und im Zeitraum abgeschlossene Vorgänge, im Zeitraum erledigte Aufgaben.
 */
class Berichtsdaten
{
    private const BERICHTE = ['Anfangsbericht', 'Jahresbericht'];

    public function __construct(
        private EntityManager $entityManager,
        private Config $config,
    ) {}

    /**
     * @return array<string, string>
     */
    public function werte(Entity $p, string $stichtag): array
    {
        $fmt = fn (?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
        $von = $this->beginn($p, $stichtag);
        $umfang = trim((string) $p->get('einwilligungsvorbehaltUmfang'));
        $kontakte = $this->kontakte($p, $von, $stichtag);

        return [
            'berichtszeitraum' => $von ? $fmt($von) . ' bis ' . $fmt($stichtag) : '',
            'betreuter.bestelltAm' => $fmt($p->get('bestellungsdatum')),
            'betreuter.aufgabenkreise' => implode(', ', (array) $p->get('aufgabenkreise')),
            'betreuter.einwilligungsvorbehalt' => $p->get('einwilligungsvorbehalt')
                ? 'ja' . ($umfang !== '' ? ', für: ' . $umfang : '') : 'nein',
            'betreuter.betreuungsart' => (string) $p->get('betreuungsart'),
            'betreuter.aktennummer' => (string) $p->get('aktennummer'),
            'kontakte' => implode("\n", $kontakte),
            'kontakte.anzahl' => (string) count($kontakte),
            'vorgaenge.offen' => $this->vorgaenge($p, ['status!=' => 'Abgeschlossen']),
            'vorgaenge.abgeschlossen' => $this->vorgaenge($p, ['status' => 'Abgeschlossen',
                'modifiedAt>=' => ($von ?: '1900-01-01') . ' 00:00:00', 'modifiedAt<=' => $stichtag . ' 23:59:59']),
            'aufgaben.erledigt' => $this->erledigt($p, $von, $stichtag),
        ];
    }

    private function beginn(Entity $p, string $stichtag): ?string
    {
        $letzter = $this->entityManager->getRDBRepository('Task')
            ->where(['betreuterId' => $p->getId(), 'fristart' => self::BERICHTE, 'status' => 'Completed',
                'dateEndDate<' => $stichtag])
            ->order('dateEndDate', 'DESC')
            ->findOne();

        return $letzter ? date('Y-m-d', strtotime($letzter->get('dateEndDate') . ' +1 day')) : $p->get('bestellungsdatum');
    }

    /**
     * Stattgefundene Termine und Anrufe an der Person oder ihren Vorgängen im Zeitraum, nach Datum.
     *
     * @return string[]
     */
    private function kontakte(Entity $p, ?string $von, string $bis): array
    {
        $vorgaenge = array_map(fn ($c) => $c->getId(), iterator_to_array(
            $this->entityManager->getRDBRepository('Case')->select(['id'])->where(['betreuterId' => $p->getId()])->find()));
        $zone = new DateTimeZone($this->config->get('timeZone') ?: 'UTC');
        $zeilen = [];

        foreach (['Meeting', 'Call'] as $typ) {
            $liste = $this->entityManager->getRDBRepository($typ)->where([
                'status' => 'Held',
                'OR' => [['parentType' => 'Betreuter', 'parentId' => $p->getId()], ['parentType' => 'Case', 'parentId' => $vorgaenge ?: ['-']]],
            ])->find();

            foreach ($liste as $a) {
                $tag = (new DateTimeImmutable($a->get('dateStart'), new DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d');

                if (($von && $tag < $von) || $tag > $bis) {
                    continue;
                }

                $art = $typ === 'Call' ? 'Telefon' : ($a->get('kontaktart') ?: 'Termin');
                $zeilen[$tag . $a->getId()] = date('d.m.Y', strtotime($tag)) . " $art: " . $a->get('name');
            }
        }

        ksort($zeilen);

        return array_values($zeilen);
    }

    /**
     * @param array<string, mixed> $bedingung
     */
    private function vorgaenge(Entity $p, array $bedingung): string
    {
        $zeilen = [];

        foreach ($this->entityManager->getRDBRepository('Case')->where(['betreuterId' => $p->getId()] + $bedingung)->order('name')->find() as $c) {
            $zeilen[] = $c->get('name') . ($c->get('vorgangsart') ? ' (' . $c->get('vorgangsart') . ')' : '');
        }

        return implode("\n", $zeilen);
    }

    private function erledigt(Entity $p, ?string $von, string $bis): string
    {
        $zeilen = [];
        $wo = ['betreuterId' => $p->getId(), 'status' => 'Completed', 'dateEndDate<=' => $bis];

        if ($von) {
            $wo['dateEndDate>='] = $von;
        }

        foreach ($this->entityManager->getRDBRepository('Task')->where($wo)->order('dateEndDate')->find() as $a) {
            $zeilen[] = date('d.m.Y', strtotime($a->get('dateEndDate'))) . ' ' . ($a->get('fristart') ?: 'Aufgabe') . ': ' . $a->get('name');
        }

        return implode("\n", $zeilen);
    }
}
