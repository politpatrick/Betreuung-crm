<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Account;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Betreuung\Tools\Adressbuch\Organisation;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * Organisationseinheiten zeigen ihre Organisation im Namen: „Geschäftsstelle Musterstadt (Jobcenter Kreis
 * Musterland)“. Wird die Organisation gewechselt oder umbenannt, ziehen die Namen nach.
 */
class EinheitName implements BeforeSave, AfterSave
{
    public static int $order = 5;

    public function __construct(
        private EntityManager $entityManager,
        private Organisation $organisation,
    ) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if (!$entity->isNew() && !$entity->isAttributeChanged('name') && !$entity->isAttributeChanged('uebergeordnetId')) {
            return;
        }

        $name = trim((string) $entity->get('name'));

        // alte und neue Organisation abschneiden, dann die aktuelle anhängen
        foreach (array_unique(array_filter([$entity->getFetched('uebergeordnetId'), $entity->get('uebergeordnetId')])) as $id) {
            $org = $this->entityManager->getEntityById('Account', $id);
            $name = $org ? $this->organisation->ohneOrganisation($name, (string) $org->get('name')) : $name;
        }

        $org = $entity->get('uebergeordnetId') ? $this->entityManager->getEntityById('Account', $entity->get('uebergeordnetId')) : null;
        $entity->set('name', $org ? $this->organisation->einheitMitOrganisation($name, (string) $org->get('name')) : $name);
    }

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew() || !$entity->isAttributeChanged('name')) {
            return;
        }

        $alt = (string) $entity->getFetched('name');

        foreach ($this->entityManager->getRDBRepository('Account')->where(['uebergeordnetId' => $entity->getId()])->find() as $einheit) {
            // ohne alte Organisation speichern, beforeSave hängt die neue an
            $einheit->set('name', $this->organisation->ohneOrganisation((string) $einheit->get('name'), $alt));
            $this->entityManager->saveEntity($einheit);
        }
    }
}
