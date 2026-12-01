<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Posteingang;

use Espo\Modules\Betreuung\Tools\Adressbuch\Organisation;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Absender eines Scans aus dem Text, bevor der Vorschlag von paperless gilt (der lernt aus wenigen Dokumenten
 * und rät oft daneben). Gesucht wird der Name, der im Text zuerst steht – meist der Briefkopf:
 *  1. unter den Institutionen (mit ihren Einheiten) und Kontakten, die zur erkannten Person gehören
 *     (an der Person und an ihren Vorgängen), im ganzen Text,
 *  2. sonst im ganzen Adressbuch, nur im Briefkopf (Anfang des Textes).
 * Nennt der Text bei einer Organisation auch eine ihrer Einheiten, ist die Einheit der Absender.
 * Namen, die auch eine betreute Person oder das Büro trägt (Angehörige gleichen Namens, der Betreuer in
 * der Anschrift), zählen nicht – sie stehen in fast jedem Brief.
 */
class AbsenderErkennung
{
    private const BRIEFKOPF = 400;
    private const MIN_LAENGE = 3;

    /** @var ?array<string, true> */
    private ?array $gesperrt = null;

    public function __construct(
        private EntityManager $entityManager,
        private Organisation $organisation,
        private \Espo\Modules\Betreuung\Tools\Adressbuch\EigeneNamen $eigeneNamen,
    ) {}

    public function erkennen(string $text, ?Entity $person): ?Entity
    {
        if (trim($text) === '') {
            return null;
        }

        $treffer = ($person ? $this->frueheste($text, $this->derPerson($person)) : null)
            ?? $this->frueheste(mb_substr($text, 0, self::BRIEFKOPF), $this->adressbuch());

        if ($treffer && $treffer->getEntityType() === 'Account' && !$treffer->get('uebergeordnetId')) {
            $einheiten = $this->entityManager->getRDBRepository('Account')
                ->where(['uebergeordnetId' => $treffer->getId()])->find();
            $treffer = $this->frueheste($text, $einheiten) ?? $treffer;
        }

        return $treffer;
    }

    /**
     * @param iterable<Entity> $eintraege
     */
    private function frueheste(string $text, iterable $eintraege): ?Entity
    {
        $best = null;
        $bestPos = PHP_INT_MAX;
        $bestLaenge = 0;
        $gesperrt = $this->gesperrteNamen();

        foreach ($eintraege as $e) {
            // Einheiten stehen im Text ohne Organisation in Klammern
            $name = $e->getEntityType() === 'Account' && $e->get('uebergeordnetId')
                ? $this->organisation->einheitName($e) : trim((string) $e->get('name'));

            if (mb_strlen($name) < self::MIN_LAENGE || isset($gesperrt[$this->normal($name)])) {
                continue;
            }

            $muster = '/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/iu';

            if (!preg_match($muster, $text, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            // früher im Text gewinnt; bei gleicher Stelle der längere (genauere) Name
            $pos = $m[0][1];

            if ($pos < $bestPos || ($pos === $bestPos && strlen($name) > $bestLaenge)) {
                [$best, $bestPos, $bestLaenge] = [$e, $pos, strlen($name)];
            }
        }

        return $best;
    }

    /**
     * Namen des Büros und betreuter Personen („Vorname Nachname“ und „Nachname, Vorname“).
     *
     * @return array<string, true>
     */
    private function gesperrteNamen(): array
    {
        if ($this->gesperrt !== null) {
            return $this->gesperrt;
        }

        // Büro (Benutzer, Absender der Abrechnungsvorlagen) und betreute Personen
        $this->gesperrt = array_fill_keys($this->eigeneNamen->namen(), true);

        foreach ($this->entityManager->getRDBRepository('Betreuter')->select(['id', 'firstName', 'lastName'])->find() as $e) {
            $vor = trim((string) $e->get('firstName'));
            $nach = trim((string) $e->get('lastName'));

            if ($vor !== '' && $nach !== '') {
                $this->gesperrt[$this->normal("$vor $nach")] = true;
                $this->gesperrt[$this->normal("$nach, $vor")] = true;
            }
        }

        return $this->gesperrt;
    }

    private function normal(string $name): string
    {
        return \Espo\Modules\Betreuung\Tools\Adressbuch\EigeneNamen::normal($name);
    }

    /**
     * Institutionen (mit Einheiten) und Kontakte an der Person und an ihren Vorgängen.
     *
     * @return list<Entity>
     */
    private function derPerson(Entity $person): array
    {
        $repo = $this->entityManager->getRDBRepository('Betreuter');
        $accountIds = [];
        $contactIds = [];

        foreach ($repo->getRelation($person, 'institutionen')->find() as $a) {
            $accountIds[] = $a->getId();
        }

        foreach ($repo->getRelation($person, 'kontakte')->find() as $k) {
            $contactIds[] = $k->getId();
        }

        $caseRepo = $this->entityManager->getRDBRepository('Case');

        foreach ($caseRepo->where(['betreuterId' => $person->getId()])->find() as $case) {
            if ($case->get('accountId')) {
                $accountIds[] = $case->get('accountId');
            }

            foreach ($caseRepo->getRelation($case, 'contacts')->find() as $k) {
                $contactIds[] = $k->getId();
            }
        }

        $familien = [];

        foreach (array_unique($accountIds) as $id) {
            $a = $this->entityManager->getEntityById('Account', $id);

            if ($a) {
                $familien = array_merge($familien, $this->organisation->familie($this->organisation->wurzel($a)));
            }
        }

        $out = [];

        if ($familien) {
            $out = iterator_to_array($this->entityManager->getRDBRepository('Account')
                ->where(['id' => array_values(array_unique($familien))])->find());
        }

        if ($contactIds) {
            $out = array_merge($out, iterator_to_array($this->entityManager->getRDBRepository('Contact')
                ->where(['id' => array_values(array_unique($contactIds))])->find()));
        }

        return array_values($out);
    }

    /**
     * Ganzes Adressbuch: Institutionen und Einheiten, Privatpersonen (Kontakte ohne Institution).
     *
     * @return iterable<Entity>
     */
    private function adressbuch(): iterable
    {
        yield from $this->entityManager->getRDBRepository('Account')->select(['id', 'name', 'uebergeordnetId'])->find();
        yield from $this->entityManager->getRDBRepository('Contact')->where(['accountId' => null])->find();
    }
}
