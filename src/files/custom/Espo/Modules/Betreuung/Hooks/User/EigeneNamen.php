<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\User;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Paperless\TagSync;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;
use Throwable;

/**
 * Benutzer umbenannt: Personen gleichen Namens erkennt paperless nur über das Aktenzeichen (siehe EigeneNamen).
 */
class EigeneNamen implements AfterSave
{
    public function __construct(
        private TagSync $tags,
        private Log $log,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        foreach (['firstName', 'lastName'] as $feld) {
            if ($entity->isAttributeChanged($feld)) {
                try {
                    $this->tags->fuerNamen([trim($entity->getFetched('firstName') . ' ' . $entity->getFetched('lastName')), trim($entity->get('firstName') . ' ' . $entity->get('lastName'))]);
                } catch (Throwable $e) {
                    $this->log->warning('Betreuung: Personen-Tags nicht abgeglichen: ' . $e->getMessage());
                }

                return;
            }
        }
    }
}
