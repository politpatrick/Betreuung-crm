/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Vorgangsauswahl: in der Autovervollständigung steht die betreute Person grau hinter dem Vorgang.
 */
define('betreuung:vorgang-person', [], function () {

    const esc = s => $('<div>').text(s ?? '').html();

    return {
        /** Zusätzlich zu ladende Attribute, wenn gerade Vorgänge gesucht werden. */
        attribute(liste, scope) {
            return scope === 'Case' ? [...(liste || []), 'betreuterName'] : liste;
        },

        /** Nach dem Rendern im Bearbeitungsmodus aufrufen. */
        anzeigen(view) {
            const $el = view.$elementName;

            if (!$el || !$el.length || !$el.data('autocomplete')) {
                return;
            }

            $el.autocomplete('setOptions', {
                formatResult: s => {
                    const person = view.foreignScope === 'Case' && s.attributes ? s.attributes.betreuterName : null;

                    return esc(s.value) + (person ? ` <span class="text-muted small">· ${esc(person)}</span>` : '');
                },
            });
        },
    };
});
