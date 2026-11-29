<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Account;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Entwürfe neu berechnen, wenn sich Name oder Anschrift eines Betreuungsgerichts ändern.
 */
class AbrechnungenAktualisieren implements AfterSave
{
    private const FELDER = ['name', 'billingAddressStreet', 'billingAddressPostalCode', 'billingAddressCity'];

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
                $ids = array_map(fn ($p) => $p->getId(), iterator_to_array($this->entityManager->getRDBRepository('Betreuter')
                    ->select(['id'])->where(['betreuungsgerichtId' => $entity->getId()])->find()));

                if ($ids) {
                    $this->service->aktualisiereEntwuerfe(['betreuterId' => $ids]);
                }

                return;
            }
        }
    }
}
