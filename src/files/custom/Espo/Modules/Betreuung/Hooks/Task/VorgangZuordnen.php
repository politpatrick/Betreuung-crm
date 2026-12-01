<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Task;

use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Fristen\VorgangZuordnung;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Berichtsaufgaben und Vergütungsanträge an den Vorgang „Rechtliche Betreuung“ der Person.
 */
class VorgangZuordnen implements BeforeSave
{
    public function __construct(private VorgangZuordnung $zuordnung) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew() || $entity->isAttributeChanged('parentId') || $entity->isAttributeChanged('fristart')) {
            $this->zuordnung->fuerAufgabe($entity);
        }
    }
}
