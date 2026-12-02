/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Untere Panels (Hauptspalte) in der persönlichen Anordnung des Benutzers, ggf. auf Reiter verteilt (siehe panel-anordnung).
 */
define('betreuung:views/record/detail-bottom-persoenlich',
    ['views/record/detail-bottom', 'betreuung:panel-anordnung'], function (DetailBottomView, PanelAnordnung) {

    return class extends DetailBottomView {

        setupPanelsFinal() {
            PanelAnordnung.anwenden(this, 'haupt');
            super.setupPanelsFinal();
        }

        selectTab(nummer, ...rest) {
            PanelAnordnung.reiterMerken(this, nummer);

            return super.selectTab(nummer, ...rest);
        }
    };
});
