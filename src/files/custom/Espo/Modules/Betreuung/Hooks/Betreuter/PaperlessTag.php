<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Betreuter;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Paperless\TagSync;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;
use Throwable;

/**
 * Creates/updates the person's tag in paperless-ngx. A paperless outage must
 * never block saving the record, so errors are only logged.
 */
class PaperlessTag implements AfterSave
{
    public static int $order = 20;

    public function __construct(
        private TagSync $tagSync,
        private Log $log,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $relevantChanged = $entity->isNew()
            || $entity->isAttributeChanged('firstName')
            || $entity->isAttributeChanged('lastName')
            || $entity->isAttributeChanged('aktenzeichen');

        if (!$relevantChanged && $entity->get('paperlessTagId')) {
            return;
        }

        try {
            $this->tagSync->sync($entity);
        } catch (Throwable $e) {
            $this->log->warning('Betreuung: paperless-Tag für ' . $entity->getId() . ' nicht synchronisiert: ' . $e->getMessage());
        }
    }
}
