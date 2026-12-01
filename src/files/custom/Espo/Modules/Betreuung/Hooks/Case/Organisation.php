<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Adressbuch\PersonVerknuepfung;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Vorgang: als Institution die Organisation (nicht die Einheit), als Kontakte nur Privatpersonen.
 * Einheiten und Ansprechpartner stehen in der Maske der Institution. Status Offen/Ruhend/Abgeschlossen:
 * alte Werte von EspoCRM (z. B. aus dem E-Mail-Import) werden umgesetzt.
 */
class Organisation implements BeforeSave
{
    public static int $order = 5;

    public function __construct(private PersonVerknuepfung $verknuepfung) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $alt = ['New' => 'Offen', 'Assigned' => 'Offen', 'Pending' => 'Ruhend',
            'Closed' => 'Abgeschlossen', 'Rejected' => 'Abgeschlossen', 'Duplicate' => 'Abgeschlossen'];

        if (isset($alt[(string) $entity->get('status')])) {
            $entity->set('status', $alt[$entity->get('status')]);
        }

        $this->verknuepfung->vorgangBereinigen($entity);
    }
}
