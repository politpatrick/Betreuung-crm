<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Classes\AppParams;

use Espo\Modules\Betreuung\Tools\Paperless\Client;
use Espo\Tools\App\AppParam;

/**
 * Browser-Adresse von paperless-ngx für Links „In paperless öffnen“ (null, wenn nicht verbunden).
 */
class PaperlessUrl implements AppParam
{
    public function __construct(private Client $client) {}

    public function get(): ?string
    {
        return $this->client->isEnabled() ? ($this->client->getPublicUrl() ?: null) : null;
    }
}
