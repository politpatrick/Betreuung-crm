<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Adressbuch;

use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Anschrift für Briefe und Anträge – überall gleich: Institution mit Postanschrift (sonst Hausanschrift, Einheit ohne
 * eigene Anschrift die ihrer Organisation), Einheiten unter ihrer Organisation, Ansprechpartner „z. Hd.“.
 */
class Anschrift
{
    public function __construct(
        private EntityManager $entityManager,
        private Organisation $organisation,
    ) {}

    /**
     * Mehrzeiliger Anschriftenblock (Name bzw. Organisation/Einheit, ggf. „z. Hd.“, Straße, PLZ Ort).
     */
    public function block(Entity $e): string
    {
        if ($e->getEntityType() === 'User') {
            return (string) $e->get('name');
        }

        // Ansprechpartner ohne eigene Anschrift: Institution, z. Hd. Name
        if ($e->getEntityType() === 'Contact' && $e->get('accountId') && !$e->get('addressStreet')) {
            $institution = $this->entityManager->getEntityById('Account', $e->get('accountId'));

            if ($institution) {
                // „z. Hd.“ unter Organisation bzw. Organisation + Einheit
                $zeilen = explode("\n", $this->block($institution));
                array_splice($zeilen, $institution->get('uebergeordnetId') ? 2 : 1, 0, ['z. Hd. ' . $e->get('name')]);

                return implode("\n", $zeilen);
            }
        }

        $kopf = [(string) $e->get('name')];

        // Einheit: Organisation über der Einheit
        if ($e->getEntityType() === 'Account' && $e->get('uebergeordnetId')) {
            $org = $this->entityManager->getEntityById('Account', $e->get('uebergeordnetId'));
            $kopf = $org ? [(string) $org->get('name'), $this->organisation->einheitName($e)] : $kopf;
        }

        $t = $this->teile($e);

        return implode("\n", array_filter(array_map('trim', [...$kopf, $t['strasse'], trim($t['plz'] . ' ' . $t['ort'])])));
    }

    /**
     * Straße, PLZ und Ort – bei Institutionen aus Organisation::anschriftQuelle.
     *
     * @return array{strasse: string, plz: string, ort: string}
     */
    public function teile(Entity $e): array
    {
        [$quelle, $feld] = $e->getEntityType() === 'Account' ? $this->organisation->anschriftQuelle($e) : [$e, 'address'];

        return [
            'strasse' => (string) $quelle->get($feld . 'Street'),
            'plz' => (string) $quelle->get($feld . 'PostalCode'),
            'ort' => (string) $quelle->get($feld . 'City'),
        ];
    }
}
