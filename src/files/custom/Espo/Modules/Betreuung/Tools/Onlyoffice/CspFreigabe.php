<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Onlyoffice;

use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;
use Espo\ORM\EntityManager;

/**
 * EspoCRM erlaubt per Content-Security-Policy nur eigene Skripte. Der Editor lädt api.js vom
 * Document Server; dessen Adresse muss daher in „clientCspScriptSourceList“ stehen.
 */
class CspFreigabe
{
    public function __construct(
        private EntityManager $entityManager,
        private Config $config,
        private ConfigWriter $configWriter,
    ) {}

    /**
     * @return ?string die freigegebene Quelle, null wenn nichts zu tun war
     */
    public function freigeben(): ?string
    {
        $integration = $this->entityManager->getEntityById('Integration', OnlyofficeService::INTEGRATION);
        $url = (string) $integration?->get('ooUrl');

        if (!$integration || !$integration->get('enabled') || !preg_match('#^(https?://[^/]+)#i', $url, $m)) {
            return null;
        }

        $quelle = strtolower($m[1]);
        $liste = $this->config->get('clientCspScriptSourceList') ?? [];

        if (in_array($quelle, $liste, true)) {
            return null;
        }

        $liste[] = $quelle;
        $this->configWriter->set('clientCspScriptSourceList', array_values($liste));
        $this->configWriter->save();

        return $quelle;
    }
}
