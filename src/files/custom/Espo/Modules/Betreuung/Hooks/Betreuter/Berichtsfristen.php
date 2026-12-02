<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Betreuter;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Fristen\Berichtsfristen as Fristen;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * „Bestellt am“ gesetzt → Erstfristen; Stichtag (Überprüfung, Einwilligungsvorbehalt, vorläufige Bestellung) geändert →
 * je eine Aufgabe davor.
 */
class Berichtsfristen implements AfterSave
{
    public static int $order = 20;

    public function __construct(private Fristen $fristen) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $this->fristen->fuerBestellung($entity);

        foreach (array_keys(Fristen::STICHTAGE) as $feld) {
            if ($entity->isAttributeChanged($feld)) {
                $this->fristen->fuerStichtag($entity, $feld);
            }
        }
    }
}
