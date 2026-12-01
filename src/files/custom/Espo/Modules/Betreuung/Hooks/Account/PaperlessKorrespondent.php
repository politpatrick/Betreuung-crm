<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Account;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Paperless\KorrespondentSync;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;
use Throwable;

/**
 * Hält den paperless-Korrespondenten zum Adressbuch-Eintrag aktuell. Ist paperless nicht erreichbar,
 * wird nur protokolliert; der Abgleich im Posteingang holt es nach.
 */
class PaperlessKorrespondent implements AfterSave
{
    public static int $order = 20;

    public function __construct(
        private KorrespondentSync $sync,
        private Log $log,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $geaendert = $entity->isNew() || !$entity->get('paperlessKorrespondentId');

        foreach (['name', 'uebergeordnetId'] as $feld) {
            $geaendert = $geaendert || $entity->isAttributeChanged($feld);
        }

        if (!$geaendert) {
            return;
        }

        // Einheiten ziehen beim Umbenennen der Organisation selbst nach (EinheitName)
        try {
            $this->sync->sync($entity);
        } catch (Throwable $e) {
            $this->log->warning('Betreuung: paperless-Korrespondent für ' . $entity->get('name') . ' nicht abgeglichen: ' . $e->getMessage());
        }
    }
}
