<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Classes\Select\CaseObj;

use Espo\Core\Select\Text\Filter;
use Espo\Core\Select\Text\Filter\Data;
use Espo\ORM\Query\Part\Condition as Cond;
use Espo\ORM\Query\Part\Expression as Expr;
use Espo\ORM\Query\Part\Where\AndGroup;
use Espo\ORM\Query\Part\Where\OrGroup;
use Espo\ORM\Query\SelectBuilder;

/**
 * Schnellsuche der Vorgänge, Wort für Wort: Jedes Wort muss im Namen, in der Beschreibung, im Vor- oder
 * Nachnamen der betreuten Person oder als Nummer vorkommen. So finden „Max Mustermann“ und
 * „Mustermann Bürgergeld“ ihre Vorgänge. „*“ steht wie in EspoCRM für beliebige Zeichen.
 */
class TextFilter implements Filter
{
    public function apply(SelectBuilder $queryBuilder, Data $data): void
    {
        $woerter = preg_split('/\s+/u', trim($data->getFilter()), -1, PREG_SPLIT_NO_EMPTY);

        if (!$woerter) {
            return;
        }

        $queryBuilder->leftJoin('betreuter');
        $alle = AndGroup::createBuilder();

        foreach ($woerter as $wort) {
            $wort = str_replace('*', '%', $wort);
            $eines = OrGroup::createBuilder()
                ->add(Cond::like(Expr::column('name'), "%$wort%"))
                ->add(Cond::like(Expr::column('description'), "%$wort%"))
                ->add(Cond::like(Expr::column('betreuter.firstName'), "$wort%"))
                ->add(Cond::like(Expr::column('betreuter.lastName'), "$wort%"));

            if (ctype_digit($wort)) {
                $eines->add(Cond::equal(Expr::column('number'), (int) $wort));
            }

            $alle->add($eines->build());
        }

        $queryBuilder->where($alle->build());
    }
}
