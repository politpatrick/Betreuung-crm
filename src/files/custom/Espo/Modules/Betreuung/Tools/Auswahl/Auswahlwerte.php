<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Auswahl;

use Espo\Core\Acl;
use Espo\Core\DataManager;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Utils\Metadata;

/**
 * Erweiterbare Auswahllisten (Feldparameter „erweiterbar“ in entityDefs, z. B. Vorgangsart, Aufgabenart,
 * Art der Institution): neue Werte aus dem „+“ bzw. „… neu anlegen“ gelten danach für alle im Büro.
 * Ergänzen darf, wer das Objekt bearbeiten oder anlegen darf; Umbenennen und Löschen bleibt dem Entity Manager.
 */
class Auswahlwerte
{
    public function __construct(
        private Metadata $metadata,
        private DataManager $dataManager,
        private Acl $acl,
    ) {}

    /**
     * @return string[] die Optionen danach
     * @throws BadRequest
     * @throws Forbidden
     */
    public function hinzufuegen(string $scope, string $feld, string $name): array
    {
        if (!$this->metadata->get(['entityDefs', $scope, 'fields', $feld, 'erweiterbar'])) {
            throw new BadRequest('Diese Auswahlliste lässt sich nicht erweitern.');
        }

        if (!$this->acl->checkScope($scope, Acl\Table::ACTION_EDIT) && !$this->acl->checkScope($scope, Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, diese Auswahlliste zu erweitern.');
        }

        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 100);

        if ($name === '') {
            throw new BadRequest('Bitte einen Namen angeben.');
        }

        $options = $this->metadata->get(['entityDefs', $scope, 'fields', $feld, 'options']) ?? [''];

        foreach ($options as $option) {
            if (mb_strtolower($option) === mb_strtolower($name)) {
                return $options;
            }
        }

        // Neue Werte vor „Sonstiges“/„Sonstige“, sonst ans Ende.
        $pos = array_search('Sonstiges', $options, true);
        $pos = $pos === false ? array_search('Sonstige', $options, true) : $pos;
        array_splice($options, $pos === false ? count($options) : $pos, 0, [$name]);

        $this->metadata->set('entityDefs', $scope, ['fields' => [$feld => ['options' => $options]]]);
        $this->metadata->save();
        $this->dataManager->clearCache();
        $this->dataManager->updateCacheTimestamp();

        return $options;
    }
}
