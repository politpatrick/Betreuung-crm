/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Standardansicht für Felder vom Typ „link-multiple“: Vorschläge mit grauem Zusatz (siehe auswahl-zusatz).
 */
define('betreuung:views/fields/link-multiple', ['views/fields/link-multiple', 'betreuung:auswahl-zusatz'], function (Feld, Zusatz) {

    return class extends Feld {

        setup() {
            super.setup();

            // Mehrfachauswahl liest die Liste direkt (ohne Getter)
            this.mandatorySelectAttributeList = Zusatz.attribute(
                this.mandatorySelectAttributeList ?? (this.panelDefs || {}).selectMandatoryAttributeList, this.foreignScope);
        }

        afterRender() {
            super.afterRender();

            if (this.isEditMode()) {
                Zusatz.anzeigen(this, this.$element);
            }
        }
    };
});
