/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktionen „Brief schreiben“ und „Neues Textdokument“ an Person, Vorgang und in der Dokumentliste.
 */
define('betreuung:handlers/brief', ['action-handler'], function (ActionHandler) {

    return class extends ActionHandler {

        isVerfuegbar() {
            const model = this.view.model;
            const betreuterId = model.entityType === 'Betreuter' ? model.id : model.get('betreuterId');

            return !!betreuterId && this.view.getAcl().check('Document', 'create');
        }

        schreiben() {
            this.oeffne({titel: 'Brief schreiben'});
        }

        neuesDokument() {
            this.oeffne({titel: 'Neues Textdokument', leer: true});
        }

        /** Dokumentliste: ohne Person, sie wird im Formular gewählt. */
        isVerfuegbarListe() {
            return this.view.getAcl().check('Document', 'create');
        }

        neuesDokumentListe() {
            this.view.createView('briefModal', 'betreuung:views/brief/modal', {titel: 'Neues Textdokument', leer: true},
                view => view.render());
        }

        oeffne(optionen) {
            const model = this.view.model;

            this.view.createView('briefModal', 'betreuung:views/brief/modal', Object.assign({
                betreuterId: model.entityType === 'Betreuter' ? model.id : model.get('betreuterId'),
                vorgangId: model.entityType === 'Case' ? model.id : null,
            }, optionen), view => view.render());
        }
    };
});
