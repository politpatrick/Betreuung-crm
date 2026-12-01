/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Seitenspalte in der persönlichen Anordnung des Benutzers (siehe panel-anordnung).
 */
define('betreuung:views/record/detail-side-persoenlich',
    ['views/record/detail-side', 'betreuung:panel-anordnung'], function (DetailSideView, PanelAnordnung) {

    return class extends DetailSideView {

        setupPanelsFinal() {
            PanelAnordnung.anwenden(this, 'seite');
            super.setupPanelsFinal();
        }
    };
});
