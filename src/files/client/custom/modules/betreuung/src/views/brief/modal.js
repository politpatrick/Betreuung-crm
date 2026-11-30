/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Formular „Brief schreiben“ / „Neues Textdokument“: Vorlage (oder leeres Dokument), Absender, Empfänger
 * und Titel wählen; das Dokument entsteht bei der betreuten Person und öffnet sich in ONLYOFFICE.
 * Ohne betreute Person (Aufruf aus der Dokumentliste) wird sie im Formular gewählt.
 */
define('betreuung:views/brief/modal', ['views/modal', 'ui/select'], function (ModalView, Select) {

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

        templateContent = `
            <div class="form-group bt-person hidden"><label>Betreute Person</label>
                <select class="form-control" name="betreuterId"><option value="">Lade …</option></select></div>
            <div class="bt-brief"></div>`

        setup() {
            this.headerText = this.options.titel || 'Brief schreiben';
            this.betreuterId = this.options.betreuterId || null;
            this.buttonList = [
                {name: 'erstellen', label: 'Erstellen und öffnen', style: 'primary', disabled: true},
                {name: 'cancel', label: 'Abbrechen'},
            ];

            if (!this.betreuterId) {
                this.wait(Espo.Ajax.getRequest('Betreuter', {
                    select: 'id,name,aktenzeichen', orderBy: 'lastName', order: 'asc', maxSize: 200,
                    where: [{type: 'notEquals', attribute: 'status', value: 'Beendet'}],
                }).then(r => this.personen = r.list));
            }
        }

        afterRender() {
            if (this.personen) {
                this.$el.find('.bt-person').removeClass('hidden').find('select').html(
                    '<option value="">Bitte wählen …</option>' + this.personen.map(p =>
                        `<option value="${esc(p.id)}">${esc(p.name)}${p.aktenzeichen ? ' – ' + esc(p.aktenzeichen) : ''}</option>`).join(''))
                    .on('change', e => {
                        this.betreuterId = e.currentTarget.value || null;
                        this.ladeOptionen();
                    });

                Select.init(this.$el.find('select[name="betreuterId"]').get(0), {matchAnyWord: true});
            }

            this.ladeOptionen();
        }

        ladeOptionen() {
            const $box = this.$el.find('.bt-brief');
            this.disableButton('erstellen');

            if (!this.betreuterId) {
                $box.html('');

                return;
            }

            $box.html('<span class="text-muted">Lade …</span>');

            Espo.Ajax.getRequest(`Betreuung/brief/optionen/${this.betreuterId}`,
                this.options.vorgangId ? {vorgangId: this.options.vorgangId} : {}
            ).then(o => this.zeige(o)).catch(xhr => this.fehler(xhr));
        }

        zeige(o) {
            const $box = this.$el.find('.bt-brief');

            $box.html(`
                <div class="form-group"><label>Vorlage</label>
                    <select class="form-control" name="vorlageId">
                        <option value="leer">Leeres Textdokument</option>
                        ${o.vorlagen.map(v => `<option value="${esc(v.id)}">${esc(v.name)}</option>`).join('')}</select></div>
                <div class="form-group"><label>Titel / Betreff</label>
                    <input class="form-control" name="betreff" maxlength="150" placeholder="z. B. Aktennotiz Hausbesuch, Antrag auf Akteneinsicht"></div>
                <div class="form-group"><label>Absender</label>
                    <select class="form-control" name="absender">${o.absender.map(e =>
                        `<option value="${esc(e.id)}">${esc(e.name)}</option>`).join('')}</select></div>
                <div class="form-group"><label>Empfänger</label>
                    <select class="form-control" name="empfaenger">${o.empfaenger.map(e =>
                        `<option value="${esc(e.id)}">${esc(e.name)}</option>`).join('')}</select>
                    <div class="small text-muted">Gericht, Institutionen und Kontaktpersonen der Person${this.options.vorgangId
                        ? ' sowie Institution und Kontakte des Vorgangs' : ''}; „Ich (intern)“ für Aktennotizen. Fehlt jemand:
                        an der Person unter „Institutionen“ bzw. „Kontaktpersonen“ verknüpfen.</div></div>`);

            // Brief: erste Briefvorlage und Gericht; neues Textdokument: leer und intern
            if (this.options.leer) {
                $box.find('[name="empfaenger"]').val(o.empfaenger.find(e => e.name.startsWith('Ich'))?.id);
            } else {
                if (o.vorlagen.length) {
                    $box.find('[name="vorlageId"]').val(o.vorlagen[0].id);
                }

                const gericht = o.empfaenger.find(e => e.name.startsWith('Gericht:'));

                if (gericht) {
                    $box.find('[name="empfaenger"]').val(gericht.id);
                }
            }

            // Auswahlfelder mit Textsuche (nach dem Vorbelegen)
            ['vorlageId', 'absender', 'empfaenger'].forEach(n =>
                Select.init($box.find(`select[name="${n}"]`).get(0), {matchAnyWord: true}));

            this.enableButton('erstellen');
            $box.find('[name="betreff"]').trigger('focus');
        }

        actionErstellen() {
            const $box = this.$el.find('.bt-brief');

            this.disableButton('erstellen');
            Espo.Ui.notify('Erstelle Dokument …');

            Espo.Ajax.postRequest('Betreuung/brief', {
                betreuterId: this.betreuterId,
                vorgangId: this.options.vorgangId,
                vorlageId: $box.find('[name="vorlageId"]').val(),
                absender: $box.find('[name="absender"]').val(),
                empfaenger: $box.find('[name="empfaenger"]').val(),
                betreff: $box.find('[name="betreff"]').val(),
            }).then(r => {
                Espo.Ui.notify(false);
                this.close();
                this.getRouter().navigate(`#BetreuungEditor/edit/${r.id}`, {trigger: true});
            }).catch(xhr => {
                Espo.Ui.notify(false);
                this.enableButton('erstellen');
                this.fehler(xhr);
            });
        }

        fehler(xhr) {
            if (xhr && xhr.getResponseHeader) {
                xhr.errorIsHandled = true;
                Espo.Ui.error(reason(xhr) || `Fehler ${xhr.status}`, true);
            }
        }
    };
});
