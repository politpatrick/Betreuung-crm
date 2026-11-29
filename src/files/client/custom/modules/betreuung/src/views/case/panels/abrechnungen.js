/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Panel „Vergütungsabrechnungen“ am Vorgang „Rechtliche Betreuung“, mit „Nächste Abrechnung“.
 */
define('betreuung:views/case/panels/abrechnungen', ['views/record/panels/relationship'], function (RelationshipPanel) {

    const reason = xhr => {
        const raw = xhr && xhr.getResponseHeader ? xhr.getResponseHeader('X-Status-Reason') : null;

        try {
            return raw ? new TextDecoder('utf-8').decode(Uint8Array.from(raw, c => c.charCodeAt(0))) : null;
        } catch (e) {
            return raw;
        }
    };

    return class extends RelationshipPanel {

        setup() {
            super.setup();

            if (this.getAcl().check('BetreuungAbrechnung', 'create')) {
                this.buttonList.unshift({
                    action: 'naechsteAbrechnung',
                    title: 'Nächste Abrechnung für den abgelaufenen Zeitraum anlegen',
                    html: '<span class="fas fa-plus"></span> Nächste Abrechnung',
                });
            }
        }

        actionNaechsteAbrechnung() {
            Espo.Ui.notify(' ... ');

            Espo.Ajax.postRequest(`Betreuung/vorgang/${this.model.id}/abrechnung`).then(r => {
                Espo.Ui.notify(false);
                this.getRouter().navigate(`#BetreuungAbrechnung/view/${r.id}`, {trigger: true});
            }).catch(xhr => {
                Espo.Ui.notify(false);

                if (xhr && xhr.getResponseHeader) {
                    xhr.errorIsHandled = true;
                    Espo.Ui.warning(reason(xhr) || `Fehler ${xhr.status}`);
                }
            });
        }
    };
});
