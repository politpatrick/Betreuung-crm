/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Untere Panels in der persönlichen Reihenfolge des Benutzers, ausgeblendete Panels verborgen.
 * Gespeichert in den Benutzereinstellungen (Preferences.betreuungPanels = {Entität: {order, hidden}}).
 * Ohne eigene Einstellung gilt die Reihenfolge des Büros (Layout-Manager).
 */
define('betreuung:views/record/detail-bottom-persoenlich', ['views/record/detail-bottom'], function (DetailBottomView) {

    return class extends DetailBottomView {

        setupPanelsFinal() {
            const eigene = (this.getPreferences().get('betreuungPanels') || {})[this.scope] || null;

            // Alle Panels (auch ausgeblendete) für „Panels anordnen“ merken – in der Reihenfolge des Büros
            this.bueroReihenfolge = this.panelList.map(p => p.name);

            if (eigene) {
                const rang = name => {
                    const i = (eigene.order || []).indexOf(name);

                    return i === -1 ? 1000 + this.bueroReihenfolge.indexOf(name) : i;
                };

                this.panelList.sort((a, b) => rang(a.name) - rang(b.name));

                (eigene.hidden || []).forEach(name => {
                    const panel = this.panelList.find(p => p.name === name);

                    if (panel) {
                        panel.hidden = true;
                        this.recordHelper.setPanelStateParam(name, 'hidden', true);
                    }
                });
            }

            super.setupPanelsFinal();
        }

        /**
         * Panels mit Bezeichnung und Sichtbarkeit für das Formular „Panels anordnen“.
         */
        getPanelUebersicht() {
            const eigene = (this.getPreferences().get('betreuungPanels') || {})[this.scope] || {};
            const ausgeblendet = eigene.hidden || [];

            return this.panelList.filter(p => p.name !== '_delimiter_').map(p => ({
                name: p.name,
                label: p.label ? this.translate(p.label, 'labels', this.scope)
                    : this.translate(p.name, 'links', this.scope),
                hidden: ausgeblendet.includes(p.name),
            }));
        }
    };
});
