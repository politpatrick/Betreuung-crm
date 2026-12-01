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
use Espo\Modules\Betreuung\Tools\Adressbuch\Bezuege;

/**
 * Vorgänge, Aufgaben bzw. Dokumente einer Institution oder eines Kontakts.
 */
class GetBezuege implements Action
{
    public function __construct(private Bezuege $service) {}

    public function process(Request $request): Response
    {
        return ResponseComposer::json($this->service->get(
            (string) $request->getRouteParam('typ'),
            (string) $request->getRouteParam('id'),
            (string) $request->getRouteParam('art'),
            $request->getQueryParam('alle') === 'true',
        ));
    }
}
