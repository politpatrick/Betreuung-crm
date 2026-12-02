<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Betreuter;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Fristen\Berichtsfristen as Fristen;
use Espo\Modules\Betreuung\Tools\Fristen\Betreuungsende;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * „Bestellt am“ gesetzt → Erstfristen; Stichtag (Überprüfung, Einwilligungsvorbehalt, vorläufige Bestellung) geändert →
 * je eine Aufgabe davor; Status auf Aufgehoben/Abgegeben/Verstorben → Abschlussliste, danach keine neuen Fristen.
 */
class Berichtsfristen implements AfterSave
{
    public static int $order = 20;

    public function __construct(
        private Fristen $fristen,
        private Betreuungsende $ende,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isAttributeChanged('status') && Betreuungsende::beendet($entity->get('status'))
            && !Betreuungsende::beendet($entity->getFetched('status'))) {
            $this->ende->abschluss($entity);
        }

        if (Betreuungsende::beendet($entity->get('status'))) {
            return;
        }

        $this->fristen->fuerBestellung($entity);

        foreach (array_keys(Fristen::STICHTAGE) as $feld) {
            if ($entity->isAttributeChanged($feld)) {
                $this->fristen->fuerStichtag($entity, $feld);
            }
        }
    }
}
