<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Meeting;

use Espo\Core\Hook\Hook\AfterRemove;
use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Kontakte\LetzterKontakt as Kontakte;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\RemoveOptions;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Stattgefunden, verschoben, umgehängt oder gelöscht → „Letzter persönlicher Kontakt“ der betroffenen Personen neu.
 */
class LetzterKontakt implements AfterSave, AfterRemove
{
    public function __construct(private Kontakte $kontakte) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew() || $entity->isAttributeChanged('status') || $entity->isAttributeChanged('dateStart')
            || $entity->isAttributeChanged('parentId') || $entity->isAttributeChanged('parentType')) {
            foreach ($this->kontakte->personenVon($entity) as $id) {
                $this->kontakte->aktualisieren($id);
            }
        }
    }

    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        foreach ($this->kontakte->personenVon($entity) as $id) {
            $this->kontakte->aktualisieren($id);
        }
    }
}
