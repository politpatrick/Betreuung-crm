/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Formular „Brief schreiben“: Vorlage, Empfänger und Betreff wählen; der Brief entsteht als Dokument
 * der betreuten Person und öffnet sich in ONLYOFFICE.
 */
define('betreuung:views/brief/modal', ['views/modal'], function (ModalView) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    const reason = xhr => {
        const raw = xhr && xhr.getResponseHeader ? xhr.getResponseHeader('X-Status-Reason') : null;

        try {
            return raw ? new TextDecoder('utf-8').decode(Uint8Array.from(raw, c => c.charCodeAt(0))) : null;
        } catch (e) {
            return raw;
        }
    };

    return class extends ModalView {

        templateContent = '<div class="bt-brief"><span class="text-muted">Lade …</span></div>'

        setup() {
            this.headerText = 'Brief schreiben';
            this.buttonList = [
                {name: 'erstellen', label: 'Erstellen und öffnen', style: 'primary', disabled: true},
                {name: 'cancel', label: 'Abbrechen'},
            ];

            this.wait(
                Espo.Ajax.getRequest(`Betreuung/brief/optionen/${this.options.betreuterId}`).then(r => this.optionen = r)
            );
        }

        afterRender() {
            const o = this.optionen;
            const $box = this.$el.find('.bt-brief');

            if (!o.vorlagen.length) {
                $box.html('<p>Es gibt noch keine aktive Briefvorlage. Lege eine unter <a href="#BetreuungBriefvorlage">Briefvorlagen</a> an.</p>');

                return;
            }

            $box.html(`
                <div class="form-group"><label>Vorlage</label>
                    <select class="form-control" name="vorlageId">${o.vorlagen.map(v =>
                        `<option value="${esc(v.id)}">${esc(v.name)}</option>`).join('')}</select></div>
                <div class="form-group"><label>Empfänger</label>
                    <select class="form-control" name="empfaenger">${o.empfaenger.map(e =>
                        `<option value="${esc(e.typ)}:${esc(e.id)}">${esc(e.name)}</option>`).join('')}</select>
                    <div class="small text-muted">Gericht, Institutionen und Kontaktpersonen, die mit der Person verknüpft sind.</div></div>
                <div class="form-group"><label>Betreff</label>
                    <input class="form-control" name="betreff" maxlength="150" placeholder="z. B. Antrag auf Akteneinsicht"></div>`);

            // Gericht vorauswählen, wenn vorhanden
            const gericht = o.empfaenger.find(e => e.name.startsWith('Gericht:'));

            if (gericht) {
                $box.find('[name="empfaenger"]').val(`${gericht.typ}:${gericht.id}`);
            }

            this.enableButton('erstellen');
            $box.find('[name="betreff"]').trigger('focus');
        }

        actionErstellen() {
            const $box = this.$el.find('.bt-brief');
            const [empfaengerTyp, empfaengerId] = $box.find('[name="empfaenger"]').val().split(':');

            this.disableButton('erstellen');
            Espo.Ui.notify('Erstelle Brief …');

            Espo.Ajax.postRequest('Betreuung/brief', {
                betreuterId: this.options.betreuterId,
                vorgangId: this.options.vorgangId,
                vorlageId: $box.find('[name="vorlageId"]').val(),
                empfaengerTyp: empfaengerTyp,
                empfaengerId: empfaengerId,
                betreff: $box.find('[name="betreff"]').val(),
            }).then(r => {
                Espo.Ui.notify(false);
                this.close();
                this.getRouter().navigate(`#BetreuungEditor/edit/${r.id}`, {trigger: true});
            }).catch(xhr => {
                Espo.Ui.notify(false);
                this.enableButton('erstellen');

                if (xhr && xhr.getResponseHeader) {
                    xhr.errorIsHandled = true;
                    Espo.Ui.error(reason(xhr) || `Fehler ${xhr.status}`, true);
                }
            });
        }
    };
});
