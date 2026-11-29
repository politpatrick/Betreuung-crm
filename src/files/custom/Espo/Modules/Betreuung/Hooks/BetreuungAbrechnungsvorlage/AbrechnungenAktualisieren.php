<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\BetreuungAbrechnungsvorlage;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Entwürfe mit dieser Vorlage neu berechnen, wenn sich Beträge oder Absender ändern.
 */
class AbrechnungenAktualisieren implements AfterSave
{
    private const FELDER = ['pNmStatErste12', 'pNmStatAb13', 'pNmAndErste12', 'pNmAndAb13', 'pMlStatErste12', 'pMlStatAb13', 'pMlAndErste12', 'pMlAndAb13', 'aufwandspauschale', 'verguetungsstufe', 'gueltigAb', 'gueltigBis', 'art'];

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
                $this->service->aktualisiereEntwuerfe(['abrechnungsvorlageId' => $entity->getId()]);

                return;
            }
        }
    }
}
