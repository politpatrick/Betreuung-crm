<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\BetreuungGenehmigung;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Fristen\Genehmigungsfristen;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Name und Zuständigkeit vor dem Speichern, Aufgabe „Verlängerung prüfen“ danach.
 */
class Fristen implements BeforeSave, AfterSave
{
    public function __construct(private Genehmigungsfristen $fristen) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $this->fristen->vorbereiten($entity);
    }

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $this->fristen->aufgabe($entity);
    }
}
