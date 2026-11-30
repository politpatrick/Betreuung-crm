/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „Panels anordnen“: Reihenfolge (Pfeile) und Sichtbarkeit (Häkchen) der unteren Panels für den
 * angemeldeten Benutzer. „Zurücksetzen“ stellt die Reihenfolge des Büros wieder her.
 */
define('betreuung:views/modals/panels-anordnen', ['views/modal'], function (ModalView) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    return class extends ModalView {

        templateContent = `
            <p class="text-muted">Gilt nur für dich, auf allen Geräten. Häkchen entfernen blendet ein Panel aus.</p>
            <ul class="list-group bt-panels" style="margin-bottom:0"></ul>`

        setup() {
            this.headerText = 'Panels anordnen';
            this.panels = this.options.panels.map(p => ({...p}));
            this.buttonList = [
                {name: 'speichern', label: 'Speichern', style: 'primary'},
                {name: 'zuruecksetzen', label: 'Zurücksetzen'},
                {name: 'cancel', label: 'Abbrechen'},
            ];
        }

        afterRender() {
            this.zeige();
        }

        zeige() {
            const $liste = this.$el.find('.bt-panels');
            const letzte = this.panels.length - 1;

            $liste.html(this.panels.map((p, i) => `
                <li class="list-group-item" data-index="${i}" style="display:flex; align-items:center; gap:10px">
                    <label style="flex:1; margin:0; font-weight:normal">
                        <input type="checkbox" data-name="sichtbar" ${p.hidden ? '' : 'checked'}> ${esc(p.label)}</label>
                    <button type="button" class="btn btn-default btn-sm" data-name="hoch" ${i === 0 ? 'disabled' : ''}
                        title="Nach oben" aria-label="${esc(p.label)} nach oben"><span class="fas fa-arrow-up"></span></button>
                    <button type="button" class="btn btn-default btn-sm" data-name="runter" ${i === letzte ? 'disabled' : ''}
                        title="Nach unten" aria-label="${esc(p.label)} nach unten"><span class="fas fa-arrow-down"></span></button>
                </li>`).join(''));

            $liste.find('[data-name="sichtbar"]').on('change', e => {
                this.panels[$(e.currentTarget).closest('li').data('index')].hidden = !e.currentTarget.checked;
            });
            $liste.find('[data-name="hoch"], [data-name="runter"]').on('click', e => {
                const i = $(e.currentTarget).closest('li').data('index');
                const j = e.currentTarget.dataset.name === 'hoch' ? i - 1 : i + 1;

                [this.panels[i], this.panels[j]] = [this.panels[j], this.panels[i]];
                this.zeige();
                this.$el.find(`li[data-index="${j}"] [data-name="${e.currentTarget.dataset.name}"]`).trigger('focus');
            });
        }

        speichere(wert) {
            const alle = {...(this.getPreferences().get('betreuungPanels') || {})};

            if (wert) {
                alle[this.options.scope] = wert;
            } else {
                delete alle[this.options.scope];
            }

            Espo.Ui.notify(' ... ');

            this.getPreferences().save({betreuungPanels: alle}, {patch: true}).then(() => {
                Espo.Ui.notify(false);
                this.close();
                window.location.reload();
            });
        }

        actionSpeichern() {
            this.speichere({
                order: this.panels.map(p => p.name),
                hidden: this.panels.filter(p => p.hidden).map(p => p.name),
            });
        }

        actionZuruecksetzen() {
            this.speichere(null);
        }
    };
});
