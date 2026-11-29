/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktion „Brief schreiben“ an betreuter Person und Vorgang.
 */
define('betreuung:handlers/brief', ['action-handler'], function (ActionHandler) {

    return class extends ActionHandler {

        isVerfuegbar() {
            const model = this.view.model;
            const betreuterId = model.entityType === 'Betreuter' ? model.id : model.get('betreuterId');

            return !!betreuterId && this.view.getAcl().check('Document', 'create');
        }

        schreiben() {
            const model = this.view.model;

            this.view.createView('briefModal', 'betreuung:views/brief/modal', {
                betreuterId: model.entityType === 'Betreuter' ? model.id : model.get('betreuterId'),
                vorgangId: model.entityType === 'Case' ? model.id : null,
            }, view => view.render());
        }
    };
});
