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
use Espo\Modules\Betreuung\Tools\Fristen\WebhookService;

/**
 * Ohne EspoCRM-Anmeldung erreichbar; geschützt durch das Webhook-Geheimnis im Header.
 */
class PostPaperlessWebhook implements Action
{
    public function __construct(private WebhookService $service) {}

    public function process(Request $request): Response
    {
        return ResponseComposer::json($this->service->handle(
            $request->getHeader(WebhookService::HEADER),
            $request->getParsedBody()
        ));
    }
}
