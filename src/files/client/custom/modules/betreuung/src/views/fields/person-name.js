/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Name (Anrede, Vorname, Nachname): die Anrede beim Bearbeiten als Suchfeld wie alle Auswahlfelder.
 */
define('betreuung:views/fields/person-name', ['views/fields/person-name', 'ui/select', 'betreuung:suchauswahl'],
    function (Feld, Select, Suche) {

    return class extends Feld {

        afterRender() {
            super.afterRender();

            if (this.isEditMode() && this.$salutation && this.$salutation.length) {
                Select.destroy(this.$salutation.get(0));
                Suche.init(this.$salutation.get(0));
            }
        }
    };
});
