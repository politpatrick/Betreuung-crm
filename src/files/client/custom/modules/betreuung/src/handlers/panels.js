/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktion „Panels anordnen“ in der Detailansicht (Haupt- und Seitenspalte).
 */
define('betreuung:handlers/panels', ['action-handler', 'betreuung:panel-anordnung'], function (ActionHandler, PanelAnordnung) {

    return class extends ActionHandler {

        anordnen() {
            // Aktionen im Menü ▾ bekommen die Datensatz-Ansicht, Knöpfe oben die Hauptansicht.
            const record = typeof this.view.getRecordView === 'function' ? this.view.getRecordView() : this.view;
            const haupt = record && typeof record.getView === 'function' ? record.getView('bottom') : null;
            const seite = record && typeof record.getView === 'function' ? record.getView('side') : null;

            if (!haupt || !seite || !haupt.bueroPanels || !seite.bueroPanels) {
                Espo.Ui.warning('Panels anordnen ist hier nicht verfügbar. Bitte die Seite neu laden (Cmd+Shift+R).');

                return;
            }

            this.view.createView('panelsAnordnen', 'betreuung:views/modals/panels-anordnen', {
                scope: this.view.model.entityType,
                uebersicht: PanelAnordnung.uebersicht(haupt, seite),
            }, view => view.render());
        }
    };
});
