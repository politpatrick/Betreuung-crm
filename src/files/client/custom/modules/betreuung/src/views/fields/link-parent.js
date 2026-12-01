/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Standardansicht für Felder vom Typ „link-parent“: Vorschläge mit grauem Zusatz (siehe auswahl-zusatz).
 */
define('betreuung:views/fields/link-parent', ['views/fields/link-parent', 'betreuung:auswahl-zusatz'], function (Feld, Zusatz) {

    return class extends Feld {

        getMandatorySelectAttributeList() {
            return Zusatz.attribute(super.getMandatorySelectAttributeList(), this.foreignScope);
        }

        afterRender() {
            super.afterRender();

            if (this.isEditMode()) {
                Zusatz.anzeigen(this, this.$elementName);
            }
        }
    };
});
