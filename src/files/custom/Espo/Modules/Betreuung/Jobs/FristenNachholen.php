<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Jobs;

use Espo\Core\Job\JobDataLess;
use Espo\Modules\Betreuung\Tools\Fristen\WebhookService;

/**
 * Geplanter Job „Betreuung: Widerspruchsfristen nachholen“ (alle 15 Minuten).
 */
class FristenNachholen implements JobDataLess
{
    public function __construct(private WebhookService $service) {}

    public function run(): void
    {
        $this->service->catchUp();
    }
}
