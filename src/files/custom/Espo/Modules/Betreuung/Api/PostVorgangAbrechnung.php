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
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;

class PostVorgangAbrechnung implements Action
{
    public function __construct(private AbrechnungService $service) {}

    public function process(Request $request): Response
    {
        $id = (string) $request->getRouteParam('id');

        if ($id === '') {
            throw new BadRequest();
        }

        $abrechnung = $this->service->naechsteAbrechnung($id);

        return ResponseComposer::json(['id' => $abrechnung->getId(), 'name' => $abrechnung->get('name')]);
    }
}
