<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Task;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Fristen\Berichtsfristen;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Jahresbericht oder Rechnungslegung erledigt → Frist fürs Folgejahr (einmal je Zeitraum).
 */
class Folgefrist implements AfterSave
{
    public function __construct(private Berichtsfristen $fristen) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isAttributeChanged('status') && $entity->get('status') === 'Completed') {
            $this->fristen->folgefrist($entity);
        }
    }
}
