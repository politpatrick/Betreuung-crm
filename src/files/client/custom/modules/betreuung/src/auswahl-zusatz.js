/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Auswahlfelder (Vorschläge beim Tippen): hinter gleichen Namen etwas Unterscheidendes in Grau –
 * beim Vorgang die betreute Person, bei der Person das Aktenzeichen bzw. Geburtsdatum, beim Kontakt die
 * Institution bzw. den Ort, bei der Institution den Ort.
 */
define('betreuung:auswahl-zusatz', [], function () {

    const esc = s => $('<div>').text(s ?? '').html();

    const ZUSATZ = {
        Case: {attribute: ['betreuterName'], text: a => a.betreuterName},
        Betreuter: {
            attribute: ['aktenzeichen', 'geburtsdatum'],
            text: (a, view) => a.aktenzeichen ||
                (a.geburtsdatum ? 'geb. ' + view.getDateTime().toDisplayDate(a.geburtsdatum) : ''),
        },
        Contact: {attribute: ['accountName', 'addressCity'], text: a => a.accountName || a.addressCity},
        Account: {attribute: ['billingAddressCity', 'shippingAddressCity'], text: a => a.billingAddressCity || a.shippingAddressCity},
    };

    return {
        /** Zusätzlich zu ladende Attribute für die gesuchte Entität. */
        attribute(liste, scope) {
            const z = ZUSATZ[scope];

            return z ? [...(liste || []), ...z.attribute] : liste;
        },

        /** Nach dem Rendern im Bearbeitungsmodus aufrufen; $el ist das Eingabefeld mit Autovervollständigung. */
        anzeigen(view, $el) {
            if (!$el || !$el.length || !$el.data('autocomplete')) {
                return;
            }

            $el.autocomplete('setOptions', {
                formatResult: s => {
                    const z = ZUSATZ[view.foreignScope];
                    const text = z && s.attributes ? z.text(s.attributes, view) : null;

                    return esc(s.value) + (text ? ` <span class="text-muted small">· ${esc(text)}</span>` : '');
                },
            });
        },
    };
});
