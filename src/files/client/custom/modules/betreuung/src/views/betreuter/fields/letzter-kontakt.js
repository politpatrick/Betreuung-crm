/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „Letzter persönlicher Kontakt“: Datum mit „vor … Tagen“; rot, wenn länger her als die Warnfrist (Config
 * „betreuungKontaktWarnungMonate“, Standard 3) oder noch kein Kontakt – nur bei aktiven Akten.
 */
define('betreuung:views/betreuter/fields/letzter-kontakt', ['views/fields/date'], function (Feld) {

    return class extends Feld {

        afterRender() {
            super.afterRender();

            if (this.isEditMode() || this.isSearchMode() || this.model.get('status') !== 'Aktiv') {
                return;
            }

            const wert = this.model.get(this.name);
            const monate = this.getConfig().get('betreuungKontaktWarnungMonate') || 3;
            const grenze = new Date();

            grenze.setMonth(grenze.getMonth() - monate);

            if (!wert) {
                this.$el.html('<span class="text-danger">noch kein Kontakt erfasst</span>');

                return;
            }

            const tage = Math.round((Date.now() - new Date(wert + 'T12:00:00')) / 86400000);
            const zusatz = $('<span>').text(tage > 0 ? ` (vor ${tage} Tagen)` : ' (heute)').addClass('text-muted');

            this.$el.append(zusatz);

            if (new Date(wert + 'T12:00:00') < grenze) {
                this.$el.addClass('text-danger').attr('title', `Länger als ${monate} Monate kein persönlicher Kontakt`);
            }
        }
    };
});
