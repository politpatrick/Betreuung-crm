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
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Onlyoffice\OnlyofficeService;
use Throwable;

/**
 * Rückkanal für ONLYOFFICE Docs (ohne Anmeldung, per JWT gesichert). ONLYOFFICE erwartet immer
 * {"error": 0}; bei 1 versucht es erneut und meldet dem Benutzer einen Speicherfehler.
 */
class PostOnlyofficeRueckmeldung implements Action
{
    public function __construct(
        private OnlyofficeService $service,
        private Log $log,
    ) {}

    public function process(Request $request): Response
    {
        $id = (string) $request->getQueryParam('dokument');

        if ($id === '') {
            throw new BadRequest();
        }

        try {
            $this->service->rueckmeldung($id, $request->getParsedBody(), $request->getHeader('Authorization'));
        } catch (Throwable $e) {
            $this->log->error('Betreuung/ONLYOFFICE: ' . $e->getMessage());

            return ResponseComposer::json(['error' => 1]);
        }

        return ResponseComposer::json(['error' => 0]);
    }
}
