<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\BetreuungAbrechnung;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Berechnet die Abrechnung, solange sie Entwurf ist; danach bleibt sie, wie beantragt.
 * Beim Ausstellen bekommt sie Rechnungsdatum und Rechnungsnummer.
 */
class Berechnen implements BeforeSave, AfterSave
{
    public function __construct(private AbrechnungService $service) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        $warEntwurf = $entity->isNew() || $entity->getFetched('status') === 'Entwurf';

        if ($warEntwurf) {
            $this->service->berechne($entity);
        }

        $ausgestellt = in_array($entity->get('status'), ['Beantragt', 'Festgesetzt', 'Bezahlt'], true);

        if ($ausgestellt && !$entity->get('antragAm')) {
            $entity->set('antragAm', date('Y-m-d'));
        }

        if ($ausgestellt) {
            $this->service->stelleAus($entity);
        }
    }

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isAttributeChanged('status')) {
            $this->service->erledigeAufgaben($entity);
            $this->service->zahlungNachhalten($entity);
        }
    }
}
