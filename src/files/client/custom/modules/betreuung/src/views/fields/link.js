/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Standardansicht für Felder vom Typ „link“: Vorschläge mit grauem Zusatz (siehe auswahl-zusatz).
 */
define('betreuung:views/fields/link', ['views/fields/link', 'betreuung:auswahl-zusatz'], function (Feld, Zusatz) {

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
