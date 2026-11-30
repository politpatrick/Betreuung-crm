<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Integration;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Onlyoffice\CspFreigabe;
use Espo\Modules\Betreuung\Tools\Onlyoffice\OnlyofficeService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Nach dem Speichern der ONLYOFFICE-Integration: Adresse des Document Servers als Skriptquelle freigeben.
 */
class OnlyofficeCsp implements AfterSave
{
    public function __construct(private CspFreigabe $csp) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->getId() === OnlyofficeService::INTEGRATION) {
            $this->csp->freigeben();
        }
    }
}
