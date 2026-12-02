/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Reiter über der ganzen Detailseite (beide Spalten): Jeder Reiter zeigt seine Feldbereiche (felder: true) und seine
 * Panels der Haupt- und Seitenspalte, die übrigen werden ausgeblendet. Zuordnung aus panel-anordnung.reiter()
 * (Standard aus clientDefs.<Entität>.betreuungReiter, je Benutzer in „Panels anordnen“ änderbar). Reiter ohne
 * Inhalt erscheinen nicht; hat ein Reiter keine Panels in der Seitenspalte, nutzt er die volle Breite.
 * Der gewählte Reiter bleibt in der Sitzung erhalten. „Bearbeiten“ wechselt in den Reiter mit den Feldern; zeichnet
 * EspoCRM eine Spalte neu, wird der Reiter erneut angewendet.
 */
define('betreuung:reiter-leiste', ['betreuung:panel-anordnung'], function (PanelAnordnung) {

    const AUS = 'bt-reiter-aus';
    let stilDa = false;

    const stil = () => {
        if (stilDa) {
            return;
        }

        stilDa = true;
        $('head').append(`<style>
            .${AUS} { display: none !important; }
            .bt-reiter-leiste { margin-bottom: 12px; }
            .record-grid.bt-ohne-seite { display: block; }
            .record-grid.bt-ohne-seite > .side { display: none; }
        </style>`);
    };

    /**
     * Reine Verteilung (testbar): je Reiter, ob er Felder zeigt und welche der vorhandenen Panels er hat.
     *
     * @param {{reiter: Array, von: function(string): string}} z
     * @param {string[]} haupt Panels der Hauptspalte
     * @param {string[]} seite Panels der Seitenspalte
     */
    const verteilung = (z, haupt, seite) => z.reiter
        .map(r => ({
            name: r.name,
            label: r.label,
            felder: !!r.felder,
            haupt: haupt.filter(n => z.von(n) === r.name),
            seite: seite.filter(n => z.von(n) === r.name),
        }))
        .filter(r => r.felder || r.haupt.length || r.seite.length);

    /** Äußere Panels eines Bereichs (keine Panels innerhalb von Panels), auch gerade ausgeblendete. */
    const aeussere = $bereich => $bereich.find('.panel[data-name]')
        .filter((_, el) => !el.parentElement.closest('.panel'));

    const panelNamen = $bereich => aeussere($bereich).map((_, el) => el.dataset.name).get()
        .filter((n, i, a) => a.indexOf(n) === i);

    return {
        verteilung: verteilung,

        /** In afterRender() der Datensatz-Ansicht aufrufen. */
        einrichten(view) {
            const z = PanelAnordnung.reiter(view);
            const $grid = view.$el.find('.record-grid').first();

            if (!z || !$grid.length) {
                return;
            }

            stil();

            const $haupt = $grid.find('> .left > .bottom');
            const $seite = $grid.find('> .side');
            const reiter = verteilung(z, panelNamen($haupt), panelNamen($seite));

            if (reiter.length < 2) {
                return;
            }

            const schluessel = 'betreuungReiter.' + view.scope;
            let aktiv = 0;

            try {
                aktiv = Math.max(0, reiter.findIndex(r => r.name === sessionStorage.getItem(schluessel)));
            } catch (e) {}

            $grid.prev('.bt-reiter-leiste').remove();

            const $leiste = $(`<div class="tabs btn-group bt-reiter-leiste">${reiter.map((r, i) =>
                `<button type="button" class="btn btn-text btn-wide" data-reiter="${i}"></button>`).join('')}</div>`);

            $leiste.find('button').each((i, el) => {
                $(el).text(reiter[i].label);
            });
            $grid.before($leiste);

            const zeigen = i => {
                const r = reiter[i];

                aktuell = i;
                $leiste.find('button').removeClass('active').eq(i).addClass('active');
                $grid.find('> .left > .middle, > .left > .extra').toggleClass(AUS, !r.felder);
                aeussere($haupt).get().forEach(el => el.classList.toggle(AUS, !r.haupt.includes(el.dataset.name)));
                aeussere($seite).get().forEach(el => el.classList.toggle(AUS, !r.seite.includes(el.dataset.name)));
                $grid.toggleClass('bt-ohne-seite', !r.seite.length);

                try {
                    sessionStorage.setItem(schluessel, r.name);
                } catch (e) {}

                // Panels, die erst sichtbar werden, laden/zeichnen lassen (z. B. Listen mit Breitenberechnung)
                view.trigger('bt-reiter', r.name);
                $(window).trigger('resize');
            };

            let aktuell = aktiv;

            // null: aktuellen Reiter erneut anwenden; 'felder': in den Reiter mit den Feldern wechseln
            view.btReiterZeigen = wunsch => {
                const i = wunsch === 'felder' ? reiter.findIndex(r => r.felder) : aktuell;

                i >= 0 && zeigen(i);
            };

            $leiste.on('click', 'button', e => zeigen(parseInt(e.currentTarget.dataset.reiter, 10)));
            zeigen(aktiv);

            if (view.btReiterVerbunden) {
                return;
            }

            // nur einmal je Ansicht verbinden; view.btReiterZeigen zeigt immer auf die aktuelle Leiste
            view.btReiterVerbunden = true;
            view.listenTo(view, 'after:set-edit-mode', () => view.btReiterZeigen && view.btReiterZeigen('felder'));
            ['bottom', 'side'].forEach(name => {
                const teil = view.getView(name);

                teil && view.listenTo(teil, 'after:render', () => view.btReiterZeigen && view.btReiterZeigen(null));
            });
        },
    };
});
