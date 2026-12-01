<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Task;

use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Fristen\AufgabePerson;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * „Betreute Person“ der Aufgabe aus Vorgang bzw. Person – nach der Zuordnung zum Vorgang.
 */
class PersonSetzen implements BeforeSave
{
    public static int $order = 20;

    public function __construct(private AufgabePerson $person) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $this->person->setzen($entity);
    }
}
