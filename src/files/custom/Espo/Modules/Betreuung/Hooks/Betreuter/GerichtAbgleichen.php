<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Betreuter;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Adressbuch\Betreuungsgericht;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Betreuungsgericht an der Person geändert → Institution des Vorgangs „Rechtliche Betreuung“.
 */
class GerichtAbgleichen implements AfterSave
{
    public function __construct(private Betreuungsgericht $gericht) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isAttributeChanged('betreuungsgerichtId')) {
            $this->gericht->vorgangAusPerson($entity);
        }
    }
}
