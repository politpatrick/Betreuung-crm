/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Panel „Ansprechpartner“ an der Institution: Kontakte dieser Institution und – bei einer Organisation –
 * ihrer Organisationseinheiten, mit Einheit, Funktion, Telefon und E-Mail. „+“ legt einen neuen an.
 */
define('betreuung:views/account/panels/ansprechpartner', ['views/record/panels/bottom'], function (BottomPanel) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    return class extends BottomPanel {

        templateContent = '<div class="bt-ap"><span class="text-muted">Lade …</span></div>'

        setup() {
            super.setup();

            this.buttonList = [
                {action: 'refresh', title: 'Aktualisieren', iconHtml: '<span class="fas fa-sync-alt"></span>'},
            ];

            if (this.getAcl().check('Contact', 'create')) {
                this.buttonList.unshift({action: 'neu', title: 'Ansprechpartner anlegen', iconHtml: '<span class="fas fa-plus"></span>'});
            }
        }

        afterRender() {
            this.laden();
        }

        actionRefresh() {
            this.laden();
        }

        actionNeu() {
            this.createView('neuerAnsprechpartner', 'views/modals/edit', {
                scope: 'Contact',
                attributes: {accountId: this.model.id, accountName: this.model.get('name'), rolle: 'Sachbearbeiter/in'},
            }, view => {
                view.render();
                this.listenToOnce(view, 'after:save', () => this.laden());
            });
        }

        laden() {
            const $box = this.$el.find('.bt-ap');

            Espo.Ajax.getRequest(`Account/${this.model.id}/einheiten`, {select: 'id,name', maxSize: 200})
                .then(r => {
                    const stellen = Object.fromEntries([[this.model.id, null], ...r.list.map(e => [e.id, e.name])]);

                    return Espo.Ajax.getRequest('Contact', {
                        select: 'id,name,accountId,title,phoneNumber,emailAddress',
                        orderBy: 'lastName', order: 'asc', maxSize: 200,
                        where: [{type: 'in', attribute: 'accountId', value: Object.keys(stellen)}],
                    }).then(k => this.zeige(k.list, stellen, r.list.length > 0));
                })
                .catch(xhr => {
                    if (xhr) {
                        xhr.errorIsHandled = true;
                    }

                    $box.html('<span class="text-muted">Ansprechpartner konnten nicht geladen werden.</span>');
                });
        }

        zeige(liste, stellen, mitEinheiten) {
            const $box = this.$el.find('.bt-ap');

            if (!liste.length) {
                $box.html('<span class="text-muted">Noch keine Ansprechpartner. Mit + anlegen.</span>');

                return;
            }

            $box.html(`
                <table class="table table-hover table-condensed" style="margin-bottom:0">
                    <thead><tr><th>Name</th>${mitEinheiten ? '<th>Einheit</th>' : ''}<th>Funktion</th><th>Telefon</th><th>E-Mail</th></tr></thead>
                    <tbody>${liste.map(k => `<tr>
                        <td><a href="#Contact/view/${esc(k.id)}">${esc(k.name)}</a></td>
                        ${mitEinheiten ? `<td>${esc(stellen[k.accountId] || '')}</td>` : ''}
                        <td>${esc(k.title || '')}</td>
                        <td>${k.phoneNumber ? `<a href="tel:${esc(k.phoneNumber)}">${esc(k.phoneNumber)}</a>` : ''}</td>
                        <td>${k.emailAddress ? `<a href="mailto:${esc(k.emailAddress)}">${esc(k.emailAddress)}</a>` : ''}</td>
                    </tr>`).join('')}</tbody>
                </table>`);
        }
    };
});
