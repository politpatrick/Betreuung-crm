/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Feld „Abrechnungsmonate“: je Monat Aufenthalt und Vermögensstatus am Monatsende (§ 9 Abs. 4 VBVG),
 * Pauschale und Betrag. Berechnet wird auf dem Server; hier werden nur die beiden Angaben bearbeitet.
 */
define('betreuung:views/betreuung-abrechnung/fields/positionen', ['views/fields/base'], function (BaseField) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    const euro = v => v === null || v === undefined ? '–'
        : new Intl.NumberFormat('de-DE', {style: 'currency', currency: 'EUR'}).format(v);

    const auswahl = (name, value, optionen) => `<select class="form-control input-sm" data-name="${name}">
        <option value="" ${value === null || value === undefined ? 'selected' : ''}>?</option>
        ${optionen.map(([v, label]) => `<option value="${v}" ${String(value) === v ? 'selected' : ''}>${label}</option>`).join('')}
        </select>`;

    return class extends BaseField {

        detailTemplateContent = '<div class="bt-pos"></div>'
        editTemplateContent = '<div class="bt-pos"></div>'
        listTemplateContent = '{{value}}'

        data() {
            const rows = this.model.get(this.name) || [];

            return {value: rows.length ? `${rows.length} Monat${rows.length === 1 ? '' : 'e'}` : ''};
        }

        afterRender() {
            super.afterRender();

            if (this.isListMode()) {
                return;
            }

            const rows = this.model.get(this.name) || [];
            const ehrenamt = this.model.get('art') === 'Ehrenamt';
            const edit = this.isEditMode();

            if (!rows.length) {
                this.$el.find('.bt-pos').html('<span class="text-muted">Wird beim Speichern berechnet.</span>');

                return;
            }

            const aufenthalt = r => edit
                ? auswahl('stationaer', r.stationaer, [['false', 'andere Wohnform'], ['true', 'stationäre Einrichtung']])
                : esc(r.aufenthalt);
            const vermoegen = r => edit
                ? auswahl('mittellos', r.mittellos, [['false', 'nicht mittellos'], ['true', 'mittellos']])
                : esc(r.vermoegen);

            this.$el.find('.bt-pos').html(`
                <table class="table table-condensed bt-pos-table" style="margin-bottom:0">
                    <thead><tr>
                        <th>${ehrenamt ? 'Jahr' : 'Monat'}</th><th>Zeitraum</th>
                        ${ehrenamt ? '' : '<th>Aufenthalt am Monatsende</th>'}
                        <th>Vermögen${ehrenamt ? '' : ' am Monatsende'}</th>
                        ${ehrenamt ? '' : '<th>Nr.</th>'}<th class="text-right">Pauschale</th>
                        <th class="text-right">Betrag</th><th>zahlt</th>
                    </tr></thead>
                    <tbody>${rows.map((r, i) => `
                        <tr data-index="${i}">
                            <td>${esc(ehrenamt ? r.jahr : r.monat)}</td>
                            <td style="white-space:nowrap">${esc(r.vonText)}–${esc(r.bisText)}</td>
                            ${ehrenamt ? '' : `<td>${aufenthalt(r)}</td>`}
                            <td>${vermoegen(r)}</td>
                            ${ehrenamt ? '' : `<td>${esc(r.nr || '')}</td>`}
                            <td class="text-right">${euro(r.pauschale)}</td>
                            <td class="text-right"><strong>${euro(r.betrag)}</strong></td>
                            <td>${esc(r.zahlung || '')}</td>
                        </tr>
                        ${r.hinweis ? `<tr><td></td><td colspan="7" class="text-warning small">${esc(r.hinweis)}</td></tr>` : ''}`).join('')}
                    </tbody>
                </table>
                ${edit ? '<div class="small text-muted" style="margin-top:4px">Beträge werden beim Speichern neu berechnet.</div>' : ''}`);
        }

        fetch() {
            const rows = (this.model.get(this.name) || []).map(r => ({...r}));
            const parse = v => v === '' ? null : v === 'true';

            this.$el.find('tr[data-index]').each((_, tr) => {
                const row = rows[tr.dataset.index];

                $(tr).find('select').each((_, sel) => row[sel.dataset.name] = parse(sel.value));
            });

            return {[this.name]: rows};
        }
    };
});
