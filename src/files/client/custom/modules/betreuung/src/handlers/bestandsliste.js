/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Knopf „Bestandsliste“ in der Liste der betreuten Personen.
 */
define('betreuung:handlers/bestandsliste', ['action-handler'], function (ActionHandler) {

    return class extends ActionHandler {

        oeffnen() {
            this.view.createView('bestandsliste', 'betreuung:views/bestandsliste/modal', {}, view => view.render());
        }
    };
});
