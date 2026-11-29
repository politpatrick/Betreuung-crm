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
use Espo\Modules\Betreuung\Tools\Posteingang\Service;

class PostAuswahlwert implements Action
{
    public function __construct(private Service $service) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();

        return ResponseComposer::json([
            'options' => $this->service->addAuswahlwert((string) ($data->feld ?? ''), (string) ($data->name ?? '')),
        ]);
    }
}
