<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Fristen;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Core\Utils\Config;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * Berichtspflichten als Aufgaben (§§ 1835, 1863, 1865 BGB): Erstfristen ab „Bestellt am“, die Überprüfung vor
 * „Überprüfung spätestens bis“ und Folgefristen nach Erledigung. Jede Frist entsteht höchstens einmal; Vorgang und
 * Person setzen danach die Task-Hooks (VorgangZuordnen, PersonSetzen). Maßgeblich bleibt, was das Gericht festlegt.
 */
class Berichtsfristen
{
    /** Aufgabenart => Monate nach Bestellung */
    public const ERSTFRISTEN = ['Vermögensverzeichnis' => 1, 'Anfangsbericht' => 3, 'Jahresbericht' => 12, 'Rechnungslegung' => 12];
    public const UEBERPRUEFUNG = 'Überprüfung/Verlängerung';
    /** Monate vor „Überprüfung spätestens bis“ */
    public const UEBERPRUEFUNG_VORLAUF = 3;
    /** Aufgabenarten, die nach Erledigung im Folgejahr wiederkehren */
    public const FOLGEFRISTEN = ['Jahresbericht', 'Rechnungslegung'];
    private const ERLEDIGT = ['Completed', 'Canceled'];

    public function __construct(
        private EntityManager $entityManager,
        private FristRechner $rechner,
        private Config $config,
    ) {}

    /**
     * Erstfristen anlegen, sofern Bestellungsdatum gesetzt und noch nicht geschehen.
     *
     * @return int Anzahl angelegter Aufgaben
     */
    public function fuerBestellung(Entity $person): int
    {
        $bestellt = $person->get('bestellungsdatum');

        if (!$bestellt || $person->get('fristenAngelegt')) {
            return 0;
        }

        // Merker zuerst und atomar setzen (ohne Hooks): überlappende Speichervorgänge legen nicht doppelt an
        $gesetzt = $this->entityManager->getQueryExecutor()->execute(
            $this->entityManager->getQueryBuilder()->update()->in('Betreuter')
                ->set(['fristenAngelegt' => true])->where(['id' => $person->getId(), 'fristenAngelegt' => false])->build()
        )->rowCount();
        $person->set('fristenAngelegt', true);

        if ($gesetzt !== 1) {
            return 0;
        }

        foreach (self::ERSTFRISTEN as $art => $monate) {
            $this->anlegen($person, $art, $art, $this->rechner->plusMonate($bestellt, $monate));
        }

        return count(self::ERSTFRISTEN);
    }

    /**
     * Eine offene Überprüfungsaufgabe vor „Überprüfung spätestens bis“: vorhandene verschieben, sonst anlegen.
     */
    public function fuerUeberpruefung(Entity $person): void
    {
        $bis = $person->get('ueberpruefungBis');

        if (!$bis) {
            return;
        }

        $faellig = $this->rechner->plusMonate($bis, -self::UEBERPRUEFUNG_VORLAUF);
        $offen = $this->entityManager->getRDBRepository('Task')
            ->where(['betreuterId' => $person->getId(), 'fristart' => self::UEBERPRUEFUNG, 'status!=' => self::ERLEDIGT])
            ->findOne();

        if ($offen) {
            if ($offen->get('dateEndDate') !== $faellig) {
                $offen->set('dateEndDate', $faellig);
                $this->entityManager->saveEntity($offen);
            }

            return;
        }

        $this->anlegen($person, self::UEBERPRUEFUNG, 'Überprüfung/Verlängerung vorbereiten', $faellig);
    }

    /**
     * Nach Erledigung eines Jahresberichts bzw. einer Rechnungslegung die Frist ein Jahr später – einmal je Zeitraum,
     * am selben Bezug (Person oder Vorgang „Rechtliche Betreuung“).
     */
    public function folgefrist(Entity $aufgabe): ?Entity
    {
        $datum = $this->faelligkeit($aufgabe);

        if (!in_array($aufgabe->get('fristart'), self::FOLGEFRISTEN, true) || !$datum) {
            return null;
        }

        $faellig = $this->rechner->plusMonate($datum, 12);
        $schonDa = $this->entityManager->getRDBRepository('Task')
            ->where([
                'fristart' => $aufgabe->get('fristart'),
                'dateEndDate' => $faellig,
                'betreuterId' => $aufgabe->get('betreuterId'),
                'id!=' => $aufgabe->getId(),
            ])
            ->findOne();

        if ($schonDa) {
            return null;
        }

        return $this->entityManager->createEntity('Task', [
            'name' => $aufgabe->get('name'),
            'fristart' => $aufgabe->get('fristart'),
            'status' => 'Not Started',
            'dateEndDate' => $faellig,
            'parentType' => $aufgabe->get('parentType'),
            'parentId' => $aufgabe->get('parentId'),
            'assignedUserId' => $aufgabe->get('assignedUserId'),
            'teamsIds' => $aufgabe->getLinkMultipleIdList('teams'),
        ]);
    }

    /**
     * Fälligkeit als Datum; bei Aufgaben mit Uhrzeit (nur dateEnd, in UTC) der Tag in der Zeitzone des Büros.
     */
    private function faelligkeit(Entity $aufgabe): ?string
    {
        if ($aufgabe->get('dateEndDate')) {
            return $aufgabe->get('dateEndDate');
        }

        $mitZeit = $aufgabe->get('dateEnd');

        return $mitZeit ? (new DateTimeImmutable($mitZeit, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($this->config->get('timeZone') ?: 'UTC'))->format('Y-m-d') : null;
    }

    private function anlegen(Entity $person, string $art, string $titel, string $faellig): Entity
    {
        return $this->entityManager->createEntity('Task', [
            'name' => $titel . ' – ' . $person->get('name'),
            'fristart' => $art,
            'status' => 'Not Started',
            'dateEndDate' => $faellig,
            'parentType' => 'Betreuter',
            'parentId' => $person->getId(),
            'assignedUserId' => $person->get('assignedUserId'),
            'teamsIds' => $person->getLinkMultipleIdList('teams'),
        ]);
    }
}
