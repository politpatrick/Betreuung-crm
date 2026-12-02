<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\BetreuungZahlung;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Zahlungen\Zahlungen;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Folgezahlung und Zuständigkeit vor dem Speichern, Aufgabe „Weiterbewilligung beantragen“ danach.
 */
class Zahlung implements BeforeSave, AfterSave
{
    public function __construct(private Zahlungen $zahlungen) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $this->zahlungen->vorbereiten($entity);
    }

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $this->zahlungen->aufgabe($entity);
    }
}
