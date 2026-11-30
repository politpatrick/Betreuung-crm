<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Adressbuch\PersonVerknuepfung;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Institution und Kontakte eines Vorgangs an der betreuten Person aufführen.
 */
class PersonVerknuepfen implements AfterSave
{
    public static int $order = 30;

    public function __construct(private PersonVerknuepfung $verknuepfung) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if (!$entity->has('contactsIds')) {
            $entity->loadLinkMultipleField('contacts');
        }

        $this->verknuepfung->fuerVorgang($entity);
    }
}
