<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Adressbuch\Betreuungsgericht;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Vorgang „Rechtliche Betreuung“: neu ohne Institution → Gericht der Person; Institution geändert →
 * Betreuungsgericht an der Person.
 */
class GerichtAbgleichen implements BeforeSave, AfterSave
{
    // vor „Organisation“ (Einheit → Organisation)
    public static int $order = 4;

    public function __construct(private Betreuungsgericht $gericht) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew() || $entity->isAttributeChanged('vorgangsart')) {
            $this->gericht->fuerNeuenVorgang($entity);
        }
    }

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isAttributeChanged('accountId') || $entity->isAttributeChanged('vorgangsart')) {
            $this->gericht->personAusVorgang($entity);
        }
    }
}
