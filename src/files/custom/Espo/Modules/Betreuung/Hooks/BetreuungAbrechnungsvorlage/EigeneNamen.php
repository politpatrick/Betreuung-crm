<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\BetreuungAbrechnungsvorlage;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Paperless\TagSync;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;
use Throwable;

/**
 * Absender einer Abrechnungsvorlage geändert: Personen gleichen Namens erkennt paperless nur über das Aktenzeichen (siehe EigeneNamen).
 */
class EigeneNamen implements AfterSave
{
    public function __construct(
        private TagSync $tags,
        private Log $log,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        foreach (['absenderName'] as $feld) {
            if ($entity->isAttributeChanged($feld)) {
                try {
                    $this->tags->fuerNamen([(string) $entity->getFetched('absenderName'), (string) $entity->get('absenderName')]);
                } catch (Throwable $e) {
                    $this->log->warning('Betreuung: Personen-Tags nicht abgeglichen: ' . $e->getMessage());
                }

                return;
            }
        }
    }
}
