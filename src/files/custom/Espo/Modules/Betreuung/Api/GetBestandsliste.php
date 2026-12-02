<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Api;

use Espo\Core\Acl;
use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Modules\Betreuung\Tools\Bestand\Bestandsliste;

/**
 * Bestandsliste zu einem Stichtag (?stichtag=) oder für einen Zeitraum (?von=&bis=), als Zeilen und CSV.
 */
class GetBestandsliste implements Action
{
    public function __construct(
        private Bestandsliste $liste,
        private Acl $acl,
    ) {}

    public function process(Request $request): Response
    {
        if (!$this->acl->checkScope('Betreuter')) {
            throw new Forbidden();
        }

        $datum = function (?string $wert): ?string {
            if ($wert === null || $wert === '') {
                return null;
            }

            if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $wert) || !strtotime($wert)) {
                throw new BadRequest('Datum im Format JJJJ-MM-TT angeben.');
            }

            return $wert;
        };
        $stichtag = $datum($request->getQueryParam('stichtag'));
        $von = $datum($request->getQueryParam('von'));
        $bis = $datum($request->getQueryParam('bis'));
        $fmt = fn (string $d) => date('d.m.Y', strtotime($d));

        if ($stichtag) {
            $zeilen = $this->liste->stichtag($stichtag);
            $titel = 'Bestand zum ' . $fmt($stichtag);
        } elseif ($von && $bis && $von <= $bis) {
            $zeilen = $this->liste->zeitraum($von, $bis);
            $titel = 'Geführte Betreuungen vom ' . $fmt($von) . ' bis ' . $fmt($bis);
        } else {
            throw new BadRequest('Stichtag oder Zeitraum (von ≤ bis) angeben.');
        }

        return ResponseComposer::json(['titel' => $titel, 'zeilen' => $zeilen, 'csv' => $this->liste->csv($zeilen)]);
    }
}
