/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Standardansicht für Auswahlfelder (enum): beim Bearbeiten ein Suchfeld (betreuung:suchauswahl) wie im
 * Posteingang statt der Auswahlliste von EspoCRM. In Filtern bleibt die Mehrfachauswahl von EspoCRM.
 * Erweiterbare Listen (Feldparameter „erweiterbar“) bekommen ein „+“ und „… neu anlegen“ unter den Treffern;
 * der neue Wert gilt danach für alle im Büro.
 */
define('betreuung:views/fields/enum', ['views/fields/enum', 'betreuung:suchauswahl'], function (Feld, Suche) {

    return class extends Feld {

        validationElementSelector = '.bt-such > input, .selectize-control'

        istErweiterbar() {
            const scope = this.entityType;

            return !!scope && !!this.getMetadata().get(['entityDefs', scope, 'fields', this.name, 'erweiterbar'])
                && (this.getAcl().checkScope(scope, 'edit') || this.getAcl().checkScope(scope, 'create'));
        }

        afterRender() {
            // EspoCRM baut seine Auswahlliste nur für nicht native <select> auf
            const nativ = this.nativeSelect;

            if (this.isEditMode()) {
                this.nativeSelect = true;
            }

            super.afterRender();
            this.nativeSelect = nativ;

            if (!this.isEditMode() || !this.$element || !this.$element.length) {
                return;
            }

            const el = this.$element.get(0);

            if (!this.istErweiterbar()) {
                Suche.init(el);

                return;
            }

            Suche.init(el, {anlegen: text => this.wertAnlegen(text)});

            const $knopf = $('<span class="input-group-btn"><button type="button" class="btn btn-default btn-icon">' +
                '<span class="fas fa-plus"></span></button></span>');

            $knopf.find('button')
                .attr('title', 'Neu anlegen (gilt für alle)')
                .on('click', () => Suche.neu(el));

            this.$element.add(this.$element.next('.bt-such')).wrapAll('<div class="input-group"></div>');
            this.$element.parent().append($knopf);
        }

        wertAnlegen(text) {
            Espo.Ui.notify(' ... ');

            return Espo.Ajax.postRequest('Betreuung/auswahlwert', {scope: this.entityType, feld: this.name, name: text})
                .then(r => {
                    Espo.Ui.notify(false);

                    // Liste dieses Felds und der übrigen Masken bis zum Neuladen aktualisieren
                    this.params.options = r.options;
                    const defs = this.getMetadata().get(['entityDefs', this.entityType, 'fields', this.name]);

                    defs && (defs.options = r.options);
                    Espo.Ui.success('„' + text + '“ angelegt.');

                    // Schon vorhanden (andere Schreibweise): den vorhandenen Wert wählen
                    return r.options.find(o => o.toLowerCase() === text.toLowerCase()) || text;
                });
        }

        focusOnInlineEdit() {
            Suche.focus(this.$element && this.$element.get(0));
        }
    };
});
