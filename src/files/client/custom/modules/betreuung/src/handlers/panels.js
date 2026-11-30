/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktion „Panels anordnen“ in der Detailansicht.
 */
define('betreuung:handlers/panels', ['action-handler'], function (ActionHandler) {

    return class extends ActionHandler {

        anordnen() {
            const record = this.view.getRecordView ? this.view.getRecordView() : null;
            const bottom = record ? record.getView('bottom') : null;

            if (!bottom || !bottom.getPanelUebersicht) {
                return;
            }

            this.view.createView('panelsAnordnen', 'betreuung:views/modals/panels-anordnen', {
                scope: this.view.model.entityType,
                panels: bottom.getPanelUebersicht(),
            }, view => view.render());
        }
    };
});
