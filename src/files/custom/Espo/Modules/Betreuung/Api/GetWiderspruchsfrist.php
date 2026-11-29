<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Modules\Betreuung\Tools\Fristen\FristRechner;

/**
 * Widerspruchsfrist zu einem Bescheiddatum, z. B. wenn im Posteingang das Dokumentdatum korrigiert wird.
 */
class GetWiderspruchsfrist implements Action
{
    public function __construct(private FristRechner $rechner) {}

    public function process(Request $request): Response
    {
        $datum = (string) $request->getQueryParam('datum');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
            throw new BadRequest('Bitte ein gültiges Datum angeben.');
        }

        return ResponseComposer::json(['datum' => $datum] + $this->rechner->widerspruchsfrist($datum));
    }
}
