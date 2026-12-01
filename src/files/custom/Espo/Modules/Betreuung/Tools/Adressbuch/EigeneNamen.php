<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Adressbuch;

use Espo\ORM\EntityManager;

/**
 * Namen des Büros: Benutzer und Absender der Abrechnungsvorlagen. Sie stehen in fast jedem Brief (Anschrift
 * „z. Hd. …“), taugen also weder zum Erkennen einer betreuten Person noch eines Absenders.
 */
class EigeneNamen
{
    /** @var ?list<string> */
    private ?array $namen = null;

    public function __construct(private EntityManager $entityManager) {}

    /**
     * Trägt das Büro diesen Namen (auch als Teil, z. B. „Patrick Kunze, Berufsbetreuer“)?
     */
    public function betrifft(string $vorname, string $nachname): bool
    {
        $vorname = trim($vorname);
        $nachname = trim($nachname);

        if ($vorname === '' || $nachname === '') {
            return false;
        }

        $muster = '/(?<![\p{L}])(?:' . preg_quote(self::normal("$vorname $nachname"), '/') . '|'
            . preg_quote(self::normal("$nachname, $vorname"), '/') . ')(?![\p{L}])/u';

        foreach ($this->namen() as $name) {
            if (preg_match($muster, $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function namen(): array
    {
        if ($this->namen !== null) {
            return $this->namen;
        }

        $namen = [];

        foreach ($this->entityManager->getRDBRepository('User')->select(['id', 'firstName', 'lastName'])
            ->where(['type' => ['admin', 'regular']])->find() as $u) {
            $namen[] = trim($u->get('firstName') . ' ' . $u->get('lastName'));
        }

        foreach ($this->entityManager->getRDBRepository('BetreuungAbrechnungsvorlage')->select(['id', 'absenderName'])->find() as $v) {
            $namen[] = (string) $v->get('absenderName');
        }

        return $this->namen = array_values(array_unique(array_filter(array_map([self::class, 'normal'], $namen))));
    }

    public function neuLaden(): void
    {
        $this->namen = null;
    }

    public static function normal(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
    }
}
