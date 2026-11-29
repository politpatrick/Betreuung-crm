<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Case;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Conflict;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Vorgang „Rechtliche Betreuung“: einmal je Person, Daten plausibel, Vorschläge aus der Person.
 */
class RechtlicheBetreuung implements BeforeSave
{
    public function __construct(private EntityManager $entityManager) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->get('vorgangsart') !== AbrechnungService::VORGANGSART || !$entity->get('betreuterId')) {
            return;
        }

        $andere = $this->entityManager->getRDBRepository('Case')
            ->where([
                'vorgangsart' => AbrechnungService::VORGANGSART,
                'betreuterId' => $entity->get('betreuterId'),
                'id!=' => $entity->hasId() ? $entity->getId() : '',
            ])
            ->findOne();

        if ($andere) {
            throw new Conflict('Für diese Person gibt es schon den Vorgang „' . $andere->get('name')
                . '“. Je Person nur ein Vorgang „Rechtliche Betreuung“.');
        }

        $betreuter = $this->entityManager->getEntityById('Betreuter', $entity->get('betreuterId'));

        if (!$entity->get('betreuungBeginn') && $betreuter?->get('bestellungsdatum')) {
            $entity->set('betreuungBeginn', $betreuter->get('bestellungsdatum'));
        }

        if (!$entity->get('name')) {
            $entity->set('name', 'Rechtliche Betreuung');
        }

        $beginn = $entity->get('betreuungBeginn');

        if ($beginn && $entity->get('abrechnungAb') && $entity->get('abrechnungAb') < $beginn) {
            throw new BadRequest('„Eigene Bestellung ab“ kann nicht vor „Betreuung wirksam seit“ liegen.');
        }

        if ($beginn && $entity->get('betreuungEnde') && $entity->get('betreuungEnde') < max($beginn, (string) $entity->get('abrechnungAb'))) {
            throw new BadRequest('Das Ende liegt vor dem Beginn.');
        }
    }
}
