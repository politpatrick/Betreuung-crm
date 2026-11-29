/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Seitenpanel „Betreuungsdaten“ am Vorgang „Rechtliche Betreuung“: zeigt die Angaben der betreuten
 * Person (gepflegt wird nur dort), die für Bericht und Abrechnung zählen.
 */
define('betreuung:views/case/panels/betreuungsdaten', ['views/record/panels/side'], function (SidePanel) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    const fmtDate = iso => iso ? iso.substring(0, 10).split('-').reverse().join('.') : '';

    return class extends SidePanel {

        templateContent = '<div class="bt-bd"><span class="text-muted">Lade …</span></div>'

        setup() {
            super.setup();
            this.listenTo(this.model, 'change:betreuterId', () => this.isRendered() && this.load());
        }

        afterRender() {
            this.load();
        }

        load() {
            const id = this.model.get('betreuterId');
            const $box = this.$el.find('.bt-bd');

            if (!id) {
                $box.html('<span class="text-muted">Keine betreute Person.</span>');

                return;
            }

            Espo.Ajax.getRequest(`Betreuter/${id}`).then(p => {
                const zeile = (label, value) => value ? `<div class="cell form-group">
                    <label class="control-label">${label}</label><div class="field">${value}</div></div>` : '';

                $box.html(
                    zeile('Betreute Person', `<a href="#Betreuter/view/${esc(p.id)}">${esc(p.name)}</a>`) +
                    zeile('Geburtsdatum', esc(fmtDate(p.geburtsdatum))) +
                    zeile('Betreuungsgericht', p.betreuungsgerichtId
                        ? `<a href="#Account/view/${esc(p.betreuungsgerichtId)}">${esc(p.betreuungsgerichtName)}</a>` : '') +
                    zeile('Aktenzeichen', esc(p.aktenzeichen)) +
                    zeile('Bestellt am', esc(fmtDate(p.bestellungsdatum))) +
                    zeile('Überprüfung spätestens bis', esc(fmtDate(p.ueberpruefungBis))) +
                    zeile('Aufgabenkreise', (p.aufgabenkreise || []).map(esc).join('<br>')) +
                    zeile('Einwilligungsvorbehalt', p.einwilligungsvorbehalt
                        ? 'ja' + (p.einwilligungsvorbehaltUmfang ? ': ' + esc(p.einwilligungsvorbehaltUmfang) : '') : '') +
                    zeile('Wohnform', esc(p.wohnform)) +
                    zeile('Vermögensstatus', esc(p.verguetung)) +
                    '<div class="small text-muted">Ändern an der betreuten Person.</div>'
                );
            }).catch(xhr => {
                if (xhr) {
                    xhr.errorIsHandled = true;
                }

                $box.html('<span class="text-muted">Kein Zugriff auf die betreute Person.</span>');
            });
        }
    };
});
