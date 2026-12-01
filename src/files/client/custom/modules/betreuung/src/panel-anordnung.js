/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Persönliche Panel-Anordnung je Bereich (Entität) in zwei Spalten, gespeichert in den Benutzereinstellungen:
 * Preferences.betreuungPanels = {Entität: {haupt: [Namen], seite: [Namen], hidden: [Namen]}}.
 * Haupt- und Seitenspalte wenden sie je für sich an: Panels der anderen Spalte und ausgeblendete entfernen,
 * hierher verschobene ergänzen, sortieren. Das Panel „default“ (Zuständig, Teams) bleibt oben in der Seite.
 */
define('betreuung:panel-anordnung', [], function () {

    const FEST = ['default', '_delimiter_'];

    const konfig = view => {
        const k = (view.getPreferences().get('betreuungPanels') || {})[view.scope];

        if (!k) {
            return null;
        }

        // Format bis 1.7.3: {order, hidden} betraf nur die Hauptspalte
        return {haupt: k.haupt || k.order || null, seite: k.seite || null, hidden: k.hidden || []};
    };

    const bezeichnung = (view, p) => p.label
        ? view.translate(p.label, 'labels', view.scope)
        : view.translate(p.name, 'links', view.scope);

    /**
     * Definition eines Panels, das in diese Spalte verschoben wurde.
     */
    const definition = (view, name, spalte) => {
        const md = view.getMetadata();
        const aufloesen = d => d.reference ? {...md.get('app.clientRecord.panels.' + d.reference), ...d} : {...d};
        const unten = (md.get(['clientDefs', view.scope, 'bottomPanels', 'detail']) || []).find(p => p.name === name);
        const seite = (md.get(['clientDefs', view.scope, 'sidePanels', 'detail']) || []).find(p => p.name === name);
        const vorlage = spalte === 'haupt' ? (unten || seite) : (seite || unten);
        let def = null;

        if (vorlage) {
            def = aufloesen(vorlage);
        } else {
            const link = ((view.model.defs || {}).links || {})[name];

            if (!link || !link.entity || !view.getAcl().check(link.entity, 'read')) {
                return null;
            }

            def = {
                name: name,
                label: view.translate(name, 'links', view.scope),
                view: 'views/record/panels/relationship',
                ...(md.get(['clientDefs', view.scope, 'relationshipPanels', name]) || {}),
            };
            def.view = def.view || 'views/record/panels/relationship';
        }

        delete def.disabled;
        def.hidden = false;
        def.actionsViewKey = name + 'Actions';
        view.recordHelper.setPanelStateParam(name, 'hidden', false);

        return def;
    };

    return {
        /**
         * In setupPanelsFinal() einer Spalte aufrufen ('haupt' = untere Panels, 'seite' = Seitenspalte).
         */
        anwenden(view, spalte) {
            view.bueroPanels = view.panelList
                .filter(p => !FEST.includes(p.name))
                .map(p => ({name: p.name, label: bezeichnung(view, p)}));

            const k = konfig(view);

            if (!k) {
                return;
            }

            const eigene = k[spalte];
            const andere = k[spalte === 'haupt' ? 'seite' : 'haupt'] || [];

            view.panelList = view.panelList.filter(p =>
                FEST.includes(p.name) || (!andere.includes(p.name) && !k.hidden.includes(p.name)));

            (eigene || []).forEach(name => {
                if (!k.hidden.includes(name) && !view.panelList.some(p => p.name === name)) {
                    const def = definition(view, name, spalte);

                    if (def) {
                        view.panelList.push(def);
                    }
                }
            });

            if (eigene) {
                const rang = name => name === 'default' ? -1
                    : (eigene.indexOf(name) === -1 ? 1000 + view.panelList.findIndex(p => p.name === name) : eigene.indexOf(name));

                view.panelList.sort((a, b) => rang(a.name) - rang(b.name));
            }
        },

        /**
         * Für das Formular: beide Spalten in aktueller Anordnung, mit Bezeichnung und Sichtbarkeit.
         */
        uebersicht(haupt, seite) {
            const k = konfig(haupt) || {haupt: null, seite: null, hidden: []};
            const label = {};

            [...haupt.bueroPanels, ...seite.bueroPanels].forEach(p => label[p.name] = label[p.name] || p.label);

            const bueroHaupt = haupt.bueroPanels.map(p => p.name);
            const bueroSeite = seite.bueroPanels.map(p => p.name).filter(n => !bueroHaupt.includes(n));
            const spalte = (eigene, buero, andere) => {
                const liste = (eigene || []).filter(n => n in label);

                buero.forEach(n => {
                    if (!liste.includes(n) && !(andere || []).includes(n)) {
                        liste.push(n);
                    }
                });

                return liste;
            };

            const h = spalte(k.haupt, bueroHaupt, k.seite);
            const s = spalte(k.seite, bueroSeite, k.haupt).filter(n => !h.includes(n));
            const eintrag = n => ({name: n, label: label[n], hidden: k.hidden.includes(n)});

            return {haupt: h.map(eintrag), seite: s.map(eintrag)};
        },
    };
});
