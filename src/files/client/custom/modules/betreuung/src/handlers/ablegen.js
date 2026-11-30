/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aktion „In paperless ablegen“ am Dokument.
 */
define('betreuung:handlers/ablegen', ['action-handler'], function (ActionHandler) {

    const reason = xhr => {
        const raw = xhr && xhr.getResponseHeader ? xhr.getResponseHeader('X-Status-Reason') : null;

        try {
            return raw ? new TextDecoder('utf-8').decode(Uint8Array.from(raw, c => c.charCodeAt(0))) : null;
        } catch (e) {
            return raw;
        }
    };

    return class extends ActionHandler {

        isVerfuegbar() {
            const m = this.view.model;

            return !!m.get('fileId') && !m.get('paperlessId') && this.view.getAcl().check(m, 'edit');
        }

        ablegen() {
            const model = this.view.model;

            Espo.Ui.notify('Lege in paperless ab … (kann bis zu einer Minute dauern)');

            Espo.Ajax.postRequest(`Betreuung/dokument/${model.id}/ablegen`, {}, {timeout: 180000}).then(r => {
                Espo.Ui.success(`In paperless abgelegt (Nr. ${r.paperlessId})`);
                model.fetch();
            }).catch(xhr => {
                Espo.Ui.notify(false);

                if (xhr && xhr.getResponseHeader) {
                    xhr.errorIsHandled = true;
                    Espo.Ui.error(reason(xhr) || `Fehler ${xhr.status}`, true);
                }
            });
        }
    };
});
