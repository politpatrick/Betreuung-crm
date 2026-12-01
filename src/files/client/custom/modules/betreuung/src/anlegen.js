/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „+“ an Verknüpfungsfeldern: fehlende Institution, Kontakt, betreute Person oder fehlenden Vorgang direkt aus
 * dem Feld anlegen (Schnellerfassung von EspoCRM). Der eingetippte Text wird zum Namen, ein Vorgang bekommt
 * die betreute Person des Datensatzes.
 */
define('betreuung:anlegen', [], function () {

    const SCOPES = ['Account', 'Contact', 'Betreuter', 'Case'];

    const name = (scope, text) => {
        if (!text) {
            return {};
        }

        if (scope === 'Contact' || scope === 'Betreuter') {
            const woerter = text.split(/\s+/);
            const nachname = woerter.pop();

            return {firstName: woerter.join(' ') || null, lastName: nachname};
        }

        return {name: text};
    };

    return {
        /** „+“ einschalten (nach setup() des Felds), sofern das Anlegen erlaubt ist. */
        einschalten(view) {
            if (SCOPES.includes(view.foreignScope) && !view.createButton
                && view.getAcl().checkScope(view.foreignScope, 'create')) {
                view.createButton = true;
                view.addActionHandler('createLink', () => view.actionCreateLink());
            }
        },

        SCOPES: SCOPES,

        /** Vorbelegung der Schnellerfassung; $text ist das Eingabefeld der Suche, scope das anzulegende Objekt. */
        attribute(view, $text, scope = view.foreignScope) {
            const werte = {};
            const gewaehlt = view.idName && view.model.get(view.idName);
            const text = $text && $text.length && !gewaehlt ? String($text.val() || '').trim() : '';

            Object.assign(werte, name(scope, text));

            const hatPerson = view.getMetadata().get(['entityDefs', scope, 'links', 'betreuter']);

            if (scope !== 'Betreuter' && hatPerson && view.model.get('betreuterId')) {
                werte.betreuterId = view.model.get('betreuterId');
                werte.betreuterName = view.model.get('betreuterName');
            }

            return werte;
        },
    };
});
