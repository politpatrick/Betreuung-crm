<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Betreuung\Tools\Fristen\AufgabePerson;
use Espo\Modules\Betreuung\Tools\Fristen\VorgangZuordnung;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Neuer Vorgang „Rechtliche Betreuung“: offene Berichtsaufgaben der Person ziehen dorthin um.
 * Wechselt ein Vorgang die Person, wechseln seine Aufgaben mit.
 */
class BetreuungsAufgaben implements AfterSave
{
    public function __construct(
        private VorgangZuordnung $zuordnung,
        private AufgabePerson $person,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->get('vorgangsart') === AbrechnungService::VORGANGSART
            && ($entity->isNew() || $entity->isAttributeChanged('vorgangsart') || $entity->isAttributeChanged('betreuterId'))) {
            $this->zuordnung->zumVorgang($entity);
        }

        if (!$entity->isNew() && $entity->isAttributeChanged('betreuterId')) {
            $this->person->fuerVorgang($entity);
        }
    }
}
