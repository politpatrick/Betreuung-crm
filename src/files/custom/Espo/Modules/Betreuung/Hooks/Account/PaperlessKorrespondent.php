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
        private \Espo\ORM\EntityManager $entityManager,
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

        try {
            $this->sync->sync($entity);

            // Einheiten tragen den Namen der Organisation im Korrespondenten
            if (!$entity->isNew() && $entity->isAttributeChanged('name')) {
                foreach ($this->entityManager->getRDBRepository('Account')->where(['uebergeordnetId' => $entity->getId()])->find() as $einheit) {
                    $this->sync->sync($einheit);
                }
            }
        } catch (Throwable $e) {
            $this->log->warning('Betreuung: paperless-Korrespondent für ' . $entity->get('name') . ' nicht abgeglichen: ' . $e->getMessage());
        }
    }
}
