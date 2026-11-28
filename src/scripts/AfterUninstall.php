<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Espo\Core\Container;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;

/**
 * Runs after uninstalling the extension (not on upgrades).
 * Removes the tab only. Data tables, roles and the team are kept on purpose:
 * a reinstall then finds all records with their team assignments intact.
 */
class AfterUninstall
{
    public function run(Container $container, array $params = []): void
    {
        $config = $container->getByClass(Config::class);
        $configWriter = $container->getByClass(InjectableFactory::class)->create(ConfigWriter::class);

        $tabList = array_values(array_filter(
            $config->get('tabList') ?? [],
            fn ($item) => $item !== 'Betreuter'
        ));

        $configWriter->set('tabList', $tabList);
        $configWriter->save();
    }
}
