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
use Espo\ORM\EntityManager;

/**
 * Runs after installing (and after every upgrade) of the "Betreuung" extension.
 * Idempotent: creates only what is missing, never overwrites admin changes.
 */
class AfterInstall
{
    private const TEAM = 'Vertretungsgruppe A';

    public function run(Container $container, array $params = []): void
    {
        $config = $container->getByClass(Config::class);
        $entityManager = $container->getByClass(EntityManager::class);
        $configWriter = $container->getByClass(InjectableFactory::class)->create(ConfigWriter::class);

        $tabList = $config->get('tabList') ?? [];
        $isFirstInstall = !in_array('Betreuter', $tabList, true);

        if ($isFirstInstall) {
            // Navigation tailored to a guardianship office; leads, opportunities, campaigns hidden.
            $configWriter->set('tabList', [
                'Betreuter', 'Case', 'Task', 'Calendar', 'Meeting', 'Call', 'Email',
                (object) ['type' => 'divider', 'text' => 'Adressbuch', 'id' => 'btAdr'],
                'Account', 'Contact', 'Document',
                (object) ['type' => 'divider', 'text' => 'Büro', 'id' => 'btBuero'],
                'User', 'Team',
            ]);

            if ($config->get('timeZone') === 'UTC') {
                $configWriter->set('timeZone', 'Europe/Berlin');
            }

            if ($config->get('weekStart') === 0) {
                $configWriter->set('weekStart', 1);
            }

            $configWriter->save();
        }

        foreach ($this->getRoles() as $name => $data) {
            $exists = $entityManager->getRDBRepository('Role')->where(['name' => $name])->findOne();

            if ($exists) {
                continue;
            }

            $entityManager->createEntity('Role', [
                'name' => $name,
                'data' => $data,
                'fieldData' => (object) [],
                'assignmentPermission' => 'team',
                'userPermission' => 'team',
                'exportPermission' => $name === 'Büro/Verwaltung' ? 'yes' : 'no',
                'massUpdatePermission' => $name === 'Nur lesen (Vertretung/Praktikum)' ? 'no' : 'yes',
                'portalPermission' => 'no',
                'groupEmailAccountPermission' => 'no',
                'dataPrivacyPermission' => 'no',
            ]);
        }

        if (!$entityManager->getRDBRepository('Team')->where(['name' => self::TEAM])->findOne()) {
            $entityManager->createEntity('Team', ['name' => self::TEAM]);
        }
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    private function getRoles(): array
    {
        $full = fn (string $level, string $delete = 'own') =>
            ['create' => 'yes', 'read' => $level, 'edit' => $level, 'delete' => $delete, 'stream' => $level];
        $read = fn (string $level) =>
            ['create' => 'no', 'read' => $level, 'edit' => 'no', 'delete' => 'no', 'stream' => $level];
        $noStream = fn (array $a) => array_diff_key($a, ['stream' => true]);
        $shared = ['create' => 'yes', 'read' => 'all', 'edit' => 'all', 'delete' => 'no', 'stream' => 'all'];

        return [
            'Betreuer/in' => [
                'Betreuter' => $full('team', 'no'),
                'Case' => $full('team'),
                'Task' => $full('team'),
                'Meeting' => $full('team'),
                'Call' => $full('team'),
                'Document' => $noStream($full('team')),
                'Email' => ['create' => 'yes', 'read' => 'team', 'edit' => 'own', 'delete' => 'own'],
                'Account' => $shared,
                'Contact' => $shared,
            ],
            'Büro/Verwaltung' => [
                'Betreuter' => $full('all', 'no'),
                'Case' => $full('all', 'no'),
                'Task' => $full('all'),
                'Meeting' => $full('all'),
                'Call' => $full('all'),
                'Document' => $noStream($full('all')),
                'Email' => ['create' => 'yes', 'read' => 'team', 'edit' => 'own', 'delete' => 'own'],
                'Account' => $shared,
                'Contact' => $shared,
            ],
            'Nur lesen (Vertretung/Praktikum)' => [
                'Betreuter' => $read('team'),
                'Case' => $read('team'),
                'Task' => $read('team'),
                'Meeting' => $read('team'),
                'Call' => $read('team'),
                'Document' => $noStream($read('team')),
                'Email' => ['create' => 'no', 'read' => 'own', 'edit' => 'no', 'delete' => 'no'],
                'Account' => $read('all'),
                'Contact' => $read('all'),
            ],
        ];
    }
}
