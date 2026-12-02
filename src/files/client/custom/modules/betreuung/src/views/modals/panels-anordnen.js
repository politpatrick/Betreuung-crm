/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „Panels anordnen“: Haupt- und Seitenspalte, Reihenfolge (Pfeile), Spalte wechseln, Sichtbarkeit (Häkchen), Reiter je
 * Panel (wo der Bereich Reiter hat),
 * für den angemeldeten Benutzer und diesen Bereich. „Zurücksetzen“ stellt die Anordnung des Büros wieder her.
 */
define('betreuung:views/modals/panels-anordnen', ['views/modal'], function (ModalView) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    const SPALTEN = {haupt: 'Hauptspalte', seite: 'Seitenspalte'};

    return class extends ModalView {

        templateContent = `
            <p class="text-muted">Gilt nur für dich, für alle Einträge dieses Bereichs und auf allen Geräten.
                Häkchen entfernen blendet ein Panel aus; die Auswahl rechts legt den Reiter fest.</p>
            <div class="row">
                <div class="col-sm-6"><h5>Hauptspalte</h5><ul class="list-group bt-panels" data-spalte="haupt"></ul></div>
                <div class="col-sm-6"><h5>Seitenspalte</h5><ul class="list-group bt-panels" data-spalte="seite"></ul></div>
            </div>`

        setup() {
            this.headerText = 'Panels anordnen';
            this.className = 'dialog dialog-record';
            this.reiter = this.options.uebersicht.reiter;
            this.spalten = {
                haupt: this.options.uebersicht.haupt.map(p => ({...p})),
                seite: this.options.uebersicht.seite.map(p => ({...p})),
            };
            this.buttonList = [
                {name: 'speichern', label: 'Speichern', style: 'primary'},
                {name: 'zuruecksetzen', label: 'Zurücksetzen'},
                {name: 'cancel', label: 'Abbrechen'},
            ];
        }

        afterRender() {
            this.zeige();
        }

        zeige(fokus = null) {
            Object.keys(SPALTEN).forEach(spalte => {
                const liste = this.spalten[spalte];
                const ziel = spalte === 'haupt' ? 'seite' : 'haupt';
                const $ul = this.$el.find(`.bt-panels[data-spalte="${spalte}"]`);

                $ul.html(liste.length ? liste.map((p, i) => `
                    <li class="list-group-item" data-index="${i}" data-name="${esc(p.name)}"
                        style="display:flex; align-items:center; gap:6px; padding:6px 10px">
                        <label style="flex:1; margin:0; font-weight:normal">
                            <input type="checkbox" data-aktion="sichtbar" ${p.hidden ? '' : 'checked'}> ${esc(p.label)}</label>
                        ${this.reiter ? `<select class="form-control input-sm" data-aktion="reiter"
                            style="width:auto" title="Reiter" aria-label="Reiter für ${esc(p.label)}">${this.reiter.map(r =>
                            `<option value="${esc(r.name)}"${r.name === p.reiter ? ' selected' : ''}>${esc(r.label)}</option>`).join('')}</select>` : ''}
                        <button type="button" class="btn btn-default btn-sm" data-aktion="hoch" ${i === 0 ? 'disabled' : ''}
                            title="Nach oben" aria-label="${esc(p.label)} nach oben"><span class="fas fa-arrow-up"></span></button>
                        <button type="button" class="btn btn-default btn-sm" data-aktion="runter" ${i === liste.length - 1 ? 'disabled' : ''}
                            title="Nach unten" aria-label="${esc(p.label)} nach unten"><span class="fas fa-arrow-down"></span></button>
                        <button type="button" class="btn btn-default btn-sm" data-aktion="wechseln"
                            title="In die ${SPALTEN[ziel]}" aria-label="${esc(p.label)} in die ${SPALTEN[ziel]}">
                            <span class="fas fa-arrow-${spalte === 'haupt' ? 'right' : 'left'}"></span></button>
                    </li>`).join('') : '<li class="list-group-item text-muted">keine Panels</li>');

                $ul.find('[data-aktion]').on('click change', e => {
                    if (e.type === 'click' && ['sichtbar', 'reiter'].includes(e.currentTarget.dataset.aktion)) {
                        return;
                    }

                    this.aktion(spalte, $(e.currentTarget).closest('li').data('index'), e.currentTarget);
                });
            });

            if (fokus) {
                this.$el.find(`li[data-name="${fokus.name}"] [data-aktion="${fokus.aktion}"]`).trigger('focus');
            }
        }

        aktion(spalte, i, el) {
            const liste = this.spalten[spalte];
            const p = liste[i];

            switch (el.dataset.aktion) {
                case 'sichtbar':
                    p.hidden = !el.checked;

                    return;
                case 'reiter':
                    p.reiter = el.value;

                    return;
                case 'hoch':
                case 'runter': {
                    const j = el.dataset.aktion === 'hoch' ? i - 1 : i + 1;

                    [liste[i], liste[j]] = [liste[j], liste[i]];
                    break;
                }
                case 'wechseln':
                    liste.splice(i, 1);
                    this.spalten[spalte === 'haupt' ? 'seite' : 'haupt'].push(p);
                    break;
            }

            this.zeige({name: p.name, aktion: el.dataset.aktion === 'wechseln' ? 'wechseln' : el.dataset.aktion});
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
            const alle = [...this.spalten.haupt, ...this.spalten.seite];

            this.speichere({
                haupt: this.spalten.haupt.map(p => p.name),
                seite: this.spalten.seite.map(p => p.name),
                hidden: alle.filter(p => p.hidden).map(p => p.name),
                // nur Abweichungen vom Standard speichern, damit spätere Standard-Änderungen ankommen
                ...(this.reiter ? {reiter: Object.fromEntries(alle.filter(p => p.reiter !== p.standard).map(p => [p.name, p.reiter]))} : {}),
            });
        }

        actionZuruecksetzen() {
            this.speichere(null);
        }
    };
});
