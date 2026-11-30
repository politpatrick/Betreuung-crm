/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktion „In paperless öffnen“ am Dokument: Detailansicht in paperless-ngx (Notizen, Fassungen, Verlauf).
 */
define('betreuung:handlers/paperless', ['action-handler'], function (ActionHandler) {

    return class extends ActionHandler {

        isVerfuegbar() {
            return !!this.view.model.get('paperlessId') && !!this.view.getHelper().getAppParam('betreuungPaperlessUrl');
        }

        oeffnen() {
            const url = this.view.getHelper().getAppParam('betreuungPaperlessUrl');

            window.open(`${url}/documents/${this.view.model.get('paperlessId')}/details`, '_blank', 'noopener');
        }
    };
});
