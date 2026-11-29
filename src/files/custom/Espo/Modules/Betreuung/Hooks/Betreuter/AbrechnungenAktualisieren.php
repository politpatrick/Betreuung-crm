<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Betreuter;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Entwürfe der Person neu berechnen, wenn sich Anschrift, Gericht oder Abrechnungsangaben ändern.
 */
class AbrechnungenAktualisieren implements AfterSave
{
    private const FELDER = ['firstName', 'lastName', 'addressStreet', 'addressPostalCode', 'addressCity', 'aktenzeichen', 'betreuungsgerichtId', 'wohnform', 'verguetung'];

    public function __construct(
        private AbrechnungService $service,
        private EntityManager $entityManager,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew()) {
            return;
        }

        foreach (self::FELDER as $feld) {
            if ($entity->isAttributeChanged($feld)) {
                $this->service->aktualisiereEntwuerfe(['betreuterId' => $entity->getId()]);

                return;
            }
        }
    }
}
