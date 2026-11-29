<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Entwürfe des Vorgangs neu berechnen, wenn sich Beginn, Ende oder Vorlage ändern.
 */
class AbrechnungenAktualisieren implements AfterSave
{
    private const FELDER = ['betreuungBeginn', 'abrechnungAb', 'betreuungEnde', 'abrechnungsvorlageId'];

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
                $this->service->aktualisiereEntwuerfe(['vorgangId' => $entity->getId()]);

                return;
            }
        }
    }
}
