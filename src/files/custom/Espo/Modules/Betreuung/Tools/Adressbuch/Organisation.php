<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Adressbuch;

use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Organisation, Organisationseinheit, Ansprechpartner: Einheiten gehören zu einer Organisation
 * („Gehört zu“), Ansprechpartner sind Kontakte mit Institution, Privatpersonen Kontakte ohne.
 * Einheiten tragen die Organisation im Namen: „Geschäftsstelle Musterstadt (Jobcenter Kreis Musterland)“.
 */
class Organisation
{
    public function __construct(private EntityManager $entityManager) {}

    /**
     * Feld der Anschrift für Briefe: die Postanschrift (billingAddress), ohne sie die Hausanschrift (shippingAddress).
     */
    public static function anschriftFeld(Entity $account): string
    {
        return $account->get('billingAddressStreet') || $account->get('billingAddressCity') || !$account->get('shippingAddressCity')
            ? 'billingAddress' : 'shippingAddress';
    }

    /**
     * Woher die Anschrift für Briefe kommt: die Institution selbst oder – bei einer Einheit ohne eigene Anschrift –
     * ihre Organisation (bzw. die nächsthöhere Ebene mit Anschrift).
     *
     * @return array{Entity, string} Institution mit Anschrift und Feld (billingAddress/shippingAddress)
     */
    public function anschriftQuelle(Entity $account): array
    {
        $e = $account;

        for ($i = 0; $i < 5; $i++) {
            if ($e->get('billingAddressStreet') || $e->get('billingAddressCity')
                || $e->get('shippingAddressStreet') || $e->get('shippingAddressCity')) {
                return [$e, self::anschriftFeld($e)];
            }

            $e = $e->get('uebergeordnetId') ? $this->entityManager->getEntityById('Account', $e->get('uebergeordnetId')) : null;

            if (!$e) {
                break;
            }
        }

        return [$account, 'billingAddress'];
    }

    /**
     * Ort der Anschrift für Briefe (siehe anschriftQuelle).
     */
    public function ort(Entity $account): ?string
    {
        [$quelle, $feld] = $this->anschriftQuelle($account);

        return $quelle->get($feld . 'City');
    }

    /**
     * Die Organisation zu einer Institution oder Einheit (oberste Ebene).
     */
    public function wurzel(Entity $account): Entity
    {
        $gesehen = [];

        while ($account->get('uebergeordnetId') && !isset($gesehen[$account->getId()])) {
            $gesehen[$account->getId()] = true;
            $oben = $this->entityManager->getEntityById('Account', $account->get('uebergeordnetId'));

            if (!$oben) {
                break;
            }

            $account = $oben;
        }

        return $account;
    }

    /**
     * Organisation zu einem Adressbuch-Eintrag: Institution/Einheit → Organisation, Ansprechpartner → Organisation
     * seiner Institution, Privatperson → null.
     */
    public function organisationVon(Entity $eintrag): ?Entity
    {
        if ($eintrag->getEntityType() === 'Account') {
            return $this->wurzel($eintrag);
        }

        if ($eintrag->getEntityType() === 'Contact' && $eintrag->get('accountId')) {
            $account = $this->entityManager->getEntityById('Account', $eintrag->get('accountId'));

            return $account ? $this->wurzel($account) : null;
        }

        return null;
    }

    /**
     * Name einer Einheit mit ihrer Organisation dahinter.
     */
    public function einheitMitOrganisation(string $einheit, string $organisation): string
    {
        return $this->ohneOrganisation($einheit, $organisation) . ' (' . $organisation . ')';
    }

    /**
     * Name ohne angehängte Organisation – für Briefanschrift und Texterkennung.
     */
    public function einheitName(Entity $account): string
    {
        $name = trim((string) $account->get('name'));
        $org = $account->get('uebergeordnetId') ? $this->entityManager->getEntityById('Account', $account->get('uebergeordnetId')) : null;

        return $org ? $this->ohneOrganisation($name, (string) $org->get('name')) : $name;
    }

    public function ohneOrganisation(string $name, string $organisation): string
    {
        $endung = ' (' . trim($organisation) . ')';
        $name = trim($name);

        return $organisation !== '' && str_ends_with($name, $endung) ? trim(substr($name, 0, -strlen($endung))) : $name;
    }

    public function istAnsprechpartner(Entity $e): bool
    {
        return $e->getEntityType() === 'Contact' && (bool) $e->get('accountId');
    }

    /**
     * Organisation mit allen Einheiten (eine Ebene) – IDs.
     *
     * @return string[]
     */
    public function familie(Entity $organisation): array
    {
        $ids = [$organisation->getId()];

        foreach ($this->entityManager->getRDBRepository('Account')->select(['id'])
            ->where(['uebergeordnetId' => $organisation->getId()])->find() as $e) {
            $ids[] = $e->getId();
        }

        return $ids;
    }
}
