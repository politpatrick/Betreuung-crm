/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * #BetreuungEditor/edit/<Dokument-ID>: Dokument in ONLYOFFICE öffnen.
 */
define('betreuung:controllers/editor', ['controller'], function (Controller) {

    return class extends Controller {

        defaultAction = 'edit'

        actionEdit(options) {
            this.main('betreuung:views/onlyoffice-editor', {documentId: options.id});
        }
    };
});
