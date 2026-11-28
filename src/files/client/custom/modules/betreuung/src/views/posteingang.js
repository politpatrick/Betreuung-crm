/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Posteingang: paperless-ngx documents tagged as inbox, processed one after another.
 */
define('betreuung:views/posteingang', ['view'], function (View) {

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    const fmtDate = iso => {
        if (!iso) {
            return '';
        }
        const [y, m, d] = iso.substring(0, 10).split('-');

        return `${d}.${m}.${y}`;
    };

    // HTTP headers arrive as Latin-1; EspoCRM sends UTF-8 (umlauts, arrows) – decode properly.
    const reason = xhr => {
        const raw = xhr && xhr.getResponseHeader ? xhr.getResponseHeader('X-Status-Reason') : null;

        if (!raw) {
            return null;
        }

        try {
            return new TextDecoder('utf-8').decode(Uint8Array.from(raw, c => c.charCodeAt(0)));
        } catch (e) {
            return raw;
        }
    };

    return class extends View {

        templateContent = `
            <div class="page-header bt-header">
                <h3>Posteingang <span class="bt-count text-muted"></span></h3>
                <div class="bt-actions">
                    <button class="btn btn-default btn-sm" data-action="reload" title="Neu laden">
                        <span class="fas fa-sync-alt"></span> Aktualisieren</button>
                    {{#if isAdmin}}<button class="btn btn-default btn-sm" data-action="syncTags"
                        title="paperless-Tags für alle betreuten Personen anlegen/aktualisieren">
                        <span class="fas fa-tags"></span> Personen-Tags abgleichen</button>
                    <button class="btn btn-default btn-sm" data-action="setupWebhook"
                        title="Legt in paperless einen Workflow an, der für Bescheide mit Rechtsbehelfsbelehrung sofort eine Widerspruchsfrist erzeugt">
                        <span class="fas fa-bolt"></span> Fristen-Webhook einrichten</button>{{/if}}
                    <a class="btn btn-default btn-sm bt-paperless-link hidden" target="_blank" rel="noopener">
                        <span class="fas fa-external-link-alt"></span> paperless</a>
                </div>
            </div>
            <div class="bt-layout">
                <div class="bt-list panel panel-default"><div class="list-group"></div></div>
                <div class="bt-main">
                    <div class="bt-empty panel panel-default hidden"><div class="panel-body"></div></div>
                    <div class="bt-work hidden">
                        <div class="bt-preview panel panel-default"><iframe title="Vorschau"></iframe></div>
                        <form class="bt-form panel panel-default" autocomplete="off">
                            <div class="panel-body"></div>
                        </form>
                    </div>
                </div>
            </div>
            <style>
                .bt-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
                .bt-header h3 { margin:0; }
                .bt-actions { display:flex; gap:6px; flex-wrap:wrap; }
                .bt-layout { display:grid; grid-template-columns: 260px 1fr; gap:12px; }
                .bt-list { max-height: calc(100vh - 160px); overflow-y:auto; margin:0; }
                .bt-list .list-group { margin:0; }
                .bt-list .list-group-item { cursor:pointer; border-left:3px solid transparent; color:inherit; }
                .bt-list .list-group-item.active { border-left-color: var(--brand-primary, #4a7ab5); }
                .bt-list .bt-item-title { font-weight:500; overflow-wrap:anywhere; }
                .bt-list .bt-item-meta { font-size:12px; opacity:.75; }
                .bt-work { display:grid; grid-template-columns: minmax(0,1fr) 380px; gap:12px; }
                .bt-preview { margin:0; min-height: 70vh; }
                .bt-preview iframe { width:100%; height: calc(100vh - 160px); min-height:60vh; border:0; display:block; }
                .bt-form { margin:0; }
                .bt-form .form-group { margin-bottom:10px; }
                .bt-form label { font-weight:500; margin-bottom:3px; }
                .bt-form .bt-sub { padding:8px 10px; border-radius:4px; background: rgba(127,127,127,.08); margin-top:6px; }
                .bt-form .bt-radio label { font-weight:normal; margin-right:12px; }
                .bt-hint { font-size:12px; opacity:.75; }
                .bt-chip { display:inline-block; margin:2px 4px 2px 0; padding:1px 8px; border-radius:10px;
                           background: rgba(127,127,127,.15); cursor:pointer; font-size:12px; }
                .bt-excerpt { font-size:12px; opacity:.8; max-height:120px; overflow:auto; white-space:pre-wrap; }
                .bt-buttons { display:flex; gap:8px; margin-top:12px; }
                @media (max-width: 1200px) {
                    .bt-work { grid-template-columns: 1fr; }
                    .bt-preview iframe { height:60vh; }
                }
                @media (max-width: 768px) {
                    .bt-layout { grid-template-columns: 1fr; }
                    .bt-list { max-height: 30vh; }
                }
            </style>
        `

        data() {
            return {isAdmin: this.getUser().isAdmin()};
        }

        setup() {
            this.documents = [];
            this.currentId = null;
            this.persons = [];
            this.options = {correspondents: [], documentTypes: []};
            this.busy = false;

            this.addActionHandler('reload', () => this.loadList());
            this.addActionHandler('syncTags', () => this.syncTags());
            this.addActionHandler('setupWebhook', () => this.setupWebhook());

            this.wait(
                Promise.all([
                    Espo.Ajax.getRequest('Betreuung/paperless/optionen').then(o => this.options = o),
                    this.loadPersons(),
                ]).catch(xhr => {
                    xhr.errorIsHandled = true;
                    this.loadError = reason(xhr) || 'paperless-ngx ist nicht erreichbar.';
                })
            );
        }

        loadPersons() {
            // Only active persons the user may read (ACL is applied by the API).
            return Espo.Ajax.getRequest('Betreuter', {
                select: 'id,name,aktenzeichen,status',
                orderBy: 'lastName',
                order: 'asc',
                maxSize: 200,
                where: [{type: 'notEquals', attribute: 'status', value: 'Beendet'}],
            }).then(r => this.persons = r.list);
        }

        afterRender() {
            this.$count = this.$el.find('.bt-count');
            this.$list = this.$el.find('.bt-list .list-group');
            this.$empty = this.$el.find('.bt-empty');
            this.$work = this.$el.find('.bt-work');
            this.$frame = this.$el.find('.bt-preview iframe');
            this.$form = this.$el.find('.bt-form');

            this.$form.on('submit', e => { e.preventDefault(); this.assign(); });

            this.$el.on('keydown', e => {
                if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    this.assign();
                }
            });

            if (this.loadError) {
                this.showEmpty(`<p><strong>Keine Verbindung zu paperless-ngx.</strong></p><p>${esc(this.loadError)}</p>
                    <p class="bt-hint">Einrichten unter Administration → Integrationen → paperless-ngx.</p>`);

                return;
            }

            this.loadList();
        }

        loadList(selectId = null) {
            Espo.Ui.notify(' ... ');

            return Espo.Ajax.getRequest('Betreuung/posteingang').then(r => {
                Espo.Ui.notify(false);
                this.documents = r.list;
                this.paperlessUrl = r.paperlessUrl;

                if (r.paperlessUrl) {
                    this.$el.find('.bt-paperless-link').attr('href', r.paperlessUrl).removeClass('hidden');
                }

                this.renderList();

                const next = this.documents.find(d => d.id === selectId) || this.documents[0];

                if (next) {
                    this.openDocument(next.id);
                } else {
                    this.showEmpty(`<p><strong>Der Posteingang ist leer.</strong></p>
                        <p class="bt-hint">Neue Scans in den Eingangsordner von paperless legen;
                        sie erscheinen hier nach der Texterkennung (meist unter einer Minute).</p>`);
                }
            }).catch(xhr => this.handleError(xhr));
        }

        renderList() {
            this.$count.text(this.documents.length ? `(${this.documents.length})` : '');

            this.$list.html(this.documents.map(d => `
                <a class="list-group-item ${d.id === this.currentId ? 'active' : ''}" data-id="${d.id}">
                    <div class="bt-item-title">${esc(d.title)}</div>
                    <div class="bt-item-meta">${fmtDate(d.created)} · ${d.page_count || '?'} S.
                        ${d.betreute.length ? ' · ' + esc(d.betreute.map(p => p.name).join(', ')) : ''}
                        ${d.frist ? `<div class="text-danger" title="Automatisch berechnete Widerspruchsfrist">
                            <span class="far fa-clock"></span> Frist ${fmtDate(d.frist)}</div>` : ''}</div>
                </a>`).join(''));

            this.$list.find('.list-group-item').on('click', e => {
                this.openDocument(parseInt(e.currentTarget.dataset.id));
            });
        }

        showEmpty(html) {
            this.currentId = null;
            this.$work.addClass('hidden');
            this.$empty.removeClass('hidden').find('.panel-body').html(html);
        }

        openDocument(id) {
            this.currentId = id;
            this.$list.find('.list-group-item').removeClass('active');
            this.$list.find(`[data-id="${id}"]`).addClass('active');
            this.$empty.addClass('hidden');
            this.$work.removeClass('hidden');
            this.$frame.attr('src', `?entryPoint=betreuungPaperlessVorschau&id=${id}`);
            this.$form.find('.panel-body').html('<span class="text-muted">Lade Vorschläge …</span>');

            Espo.Ajax.getRequest(`Betreuung/posteingang/${id}`)
                .then(r => {
                    if (this.currentId === id) {
                        this.renderForm(r);
                    }
                })
                .catch(xhr => this.handleError(xhr));
        }

        renderForm(r) {
            const doc = r.document;
            const suggestedIds = r.betreute.map(p => p.id);
            const preselect = suggestedIds.length === 1 ? suggestedIds[0] : '';

            // Suggested persons first, then everyone else.
            const persons = [
                ...this.persons.filter(p => suggestedIds.includes(p.id)),
                ...r.betreute.filter(p => !this.persons.some(x => x.id === p.id)),
                ...this.persons.filter(p => !suggestedIds.includes(p.id)),
            ];

            const personOptions = persons.map(p =>
                `<option value="${esc(p.id)}" ${p.id === preselect ? 'selected' : ''}>` +
                `${suggestedIds.includes(p.id) ? '★ ' : ''}${esc(p.name)}` +
                `${p.aktenzeichen ? ' – ' + esc(p.aktenzeichen) : ''}</option>`).join('');

            const select = (name, list, value) => `<select class="form-control input-sm" name="${name}">
                <option value="">–</option>${list.map(o =>
                    `<option value="${o.id}" ${o.id === value ? 'selected' : ''}>${esc(o.name)}</option>`).join('')}
                </select>`;

            const enumOptions = (scope, field) =>
                (this.getMetadata().get(['entityDefs', scope, 'fields', field, 'options']) || [])
                    .filter(v => v !== '').map(v => `<option>${esc(v)}</option>`).join('');

            // Fristvorschläge vom Server: Bekanntgabe am 4. Tag + 1 Monat, Wochenende/Feiertag beachtet.
            const vorschlaege = r.fristVorschlaege || [];
            const created = (doc.created || '').substring(0, 10);
            const standard = vorschlaege.find(v => v.datum === created) || vorschlaege[vorschlaege.length - 1];
            const dateChips = vorschlaege.map(v => `<span class="bt-chip" data-frist="${v.fristende}"
                    title="Bekanntgabe ${fmtDate(v.bekanntgabe)} (4. Tag) + 1 Monat${v.verschoben ? ', verschoben wegen ' + esc(v.verschoben) : ''}"
                    >${fmtDate(v.datum)} → ${fmtDate(v.fristende)}</span>`).join('');

            this.$form.find('.panel-body').html(`
                <div class="form-group">
                    <label>Betreute Person</label>
                    <select class="form-control" name="betreuterId" required>
                        <option value="">${suggestedIds.length ? 'Bitte wählen (★ = Vorschlag)' : 'Bitte wählen …'}</option>
                        ${personOptions}
                    </select>
                    ${!suggestedIds.length ? '<div class="bt-hint">paperless hat keine Person erkannt.</div>' : ''}
                </div>
                <div class="form-group">
                    <label>Titel</label>
                    <input class="form-control input-sm" name="title" value="${esc(doc.title)}" maxlength="128">
                </div>
                <div class="row">
                    <div class="form-group col-sm-6"><label>Absender</label>
                        ${select('correspondentId', this.options.correspondents, r.correspondentId)}</div>
                    <div class="form-group col-sm-6"><label>Dokumenttyp</label>
                        ${select('documentTypeId', this.options.documentTypes, r.documentTypeId)}</div>
                </div>
                <div class="form-group">
                    <label>Vorgang</label>
                    <div class="bt-radio">
                        <label><input type="radio" name="vorgangMode" value="none" checked> keiner</label>
                        <label><input type="radio" name="vorgangMode" value="new"> neu</label>
                        <label><input type="radio" name="vorgangMode" value="existing"> bestehender</label>
                    </div>
                    <div class="bt-sub bt-vorgang-new hidden">
                        <input class="form-control input-sm" name="vorgangName" placeholder="Bezeichnung, z. B. Widerspruch Bescheid …">
                        <select class="form-control input-sm" name="vorgangsart" style="margin-top:6px">${enumOptions('Case', 'vorgangsart')}</select>
                    </div>
                    <div class="bt-sub bt-vorgang-existing hidden">
                        <select class="form-control input-sm" name="vorgangId"><option value="">Erst Person wählen</option></select>
                    </div>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="taskEnabled"> Frist anlegen</label>
                    <div class="bt-sub bt-task hidden">
                        <input class="form-control input-sm" name="taskName" placeholder="z. B. Widerspruch einlegen">
                        <div class="row" style="margin-top:6px">
                            <div class="col-xs-6"><input type="date" class="form-control input-sm" name="taskDate"
                                value="${standard ? standard.fristende : ''}"></div>
                            <div class="col-xs-6"><select class="form-control input-sm" name="fristart">
                                ${enumOptions('Task', 'fristart')}</select></div>
                        </div>
                        ${dateChips ? `<div class="bt-hint" style="margin-top:4px">Widerspruchsfrist bei Datum im Schreiben: ${dateChips}</div>` : ''}
                        <div class="bt-hint bt-auto-frist hidden" style="margin-top:6px"></div>
                    </div>
                </div>
                <div class="bt-buttons">
                    <button type="submit" class="btn btn-primary" data-name="assign">
                        Zuordnen &amp; weiter</button>
                    <button type="button" class="btn btn-default" data-name="skip">Überspringen</button>
                </div>
                <div class="bt-hint" style="margin-top:4px">Tastatur: Strg/Cmd + Enter = zuordnen</div>
                ${r.excerpt ? `<hr><div class="bt-hint">Erkannter Text</div><div class="bt-excerpt">${esc(r.excerpt)}</div>` : ''}
                <div class="bt-hint" style="margin-top:6px"><a href="${esc(r.paperlessUrl)}/documents/${doc.id}/details"
                    target="_blank" rel="noopener">In paperless öffnen</a> · ${esc(doc.original_file_name || '')}</div>
            `);

            const $f = this.$form;
            $f.find('[name="fristart"]').val('Widerspruchsfrist');

            if (r.autoFrist) {
                // Beim Einlesen berechnete Frist übernehmen: prüfen, ggf. korrigieren, bestätigen.
                $f.find('[name="taskEnabled"]').prop('checked', true);
                $f.find('.bt-task').removeClass('hidden');
                $f.find('[name="taskName"]').val(r.autoFrist.name);
                $f.find('[name="taskDate"]').val(r.autoFrist.dateEndDate);
                $f.find('[name="fristart"]').val(r.autoFrist.fristart || 'Widerspruchsfrist');
                $f.find('.bt-auto-frist').removeClass('hidden').html(
                    '<span class="far fa-clock"></span> <strong>Beim Einlesen automatisch berechnet</strong> ' +
                    '(Bekanntgabe am 4. Tag + 1 Monat). Bitte prüfen. Häkchen entfernen = keine Frist, ' +
                    'die automatische Aufgabe wird dann abgebrochen.');
            }

            $f.find('[name="vorgangMode"]').on('change', () => this.toggleVorgang());
            $f.find('[name="betreuterId"]').on('change', () => this.toggleVorgang());
            $f.find('[name="taskEnabled"]').on('change', e => {
                $f.find('.bt-task').toggleClass('hidden', !e.currentTarget.checked);
            });
            $f.find('.bt-chip').on('click', e => $f.find('[name="taskDate"]').val(e.currentTarget.dataset.frist));
            $f.find('[data-name="skip"]').on('click', () => this.next());

            $f.find('[name="betreuterId"]').trigger('focus');
        }

        toggleVorgang() {
            const $f = this.$form;
            const mode = $f.find('[name="vorgangMode"]:checked').val();
            const betreuterId = $f.find('[name="betreuterId"]').val();

            $f.find('.bt-vorgang-new').toggleClass('hidden', mode !== 'new');
            $f.find('.bt-vorgang-existing').toggleClass('hidden', mode !== 'existing');

            if (mode !== 'existing') {
                return;
            }

            const $sel = $f.find('[name="vorgangId"]');

            if (!betreuterId) {
                $sel.html('<option value="">Erst Person wählen</option>');

                return;
            }

            $sel.html('<option value="">Lade …</option>');

            Espo.Ajax.getRequest(`Betreuter/${betreuterId}/vorgaenge`, {
                select: 'id,name,status', orderBy: 'createdAt', order: 'desc', maxSize: 50,
                where: [{type: 'notIn', attribute: 'status', value: ['Closed', 'Rejected', 'Duplicate']}],
            }).then(r => {
                $sel.html(r.list.length
                    ? r.list.map(c => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('')
                    : '<option value="">Keine offenen Vorgänge</option>');
            }).catch(xhr => this.handleError(xhr));
        }

        assign() {
            if (this.busy || !this.currentId) {
                return;
            }

            const $f = this.$form;
            const val = n => $f.find(`[name="${n}"]`).val();
            const betreuterId = val('betreuterId');

            if (!betreuterId) {
                Espo.Ui.warning('Bitte eine betreute Person auswählen.');
                $f.find('[name="betreuterId"]').trigger('focus');

                return;
            }

            const mode = $f.find('[name="vorgangMode"]:checked').val();
            const taskEnabled = $f.find('[name="taskEnabled"]').is(':checked');

            if (taskEnabled && !val('taskDate')) {
                Espo.Ui.warning('Bitte ein Fristdatum angeben.');

                return;
            }

            if (mode === 'existing' && !val('vorgangId')) {
                Espo.Ui.warning('Bitte einen Vorgang auswählen.');

                return;
            }

            const payload = {
                betreuterId: betreuterId,
                title: val('title'),
                correspondentId: val('correspondentId') ? parseInt(val('correspondentId')) : null,
                documentTypeId: val('documentTypeId') ? parseInt(val('documentTypeId')) : null,
                vorgang: {mode: mode, name: val('vorgangName'), vorgangsart: val('vorgangsart'), id: val('vorgangId')},
                task: {enabled: taskEnabled, name: val('taskName'), date: val('taskDate'), fristart: val('fristart')},
            };

            const id = this.currentId;
            this.busy = true;
            $f.find('button').prop('disabled', true);
            Espo.Ui.notify('Ordne zu …');

            Espo.Ajax.postRequest(`Betreuung/posteingang/${id}/zuordnen`, payload)
                .then(() => {
                    Espo.Ui.success('Zugeordnet');
                    this.next(true);
                })
                .catch(xhr => this.handleError(xhr))
                .finally(() => {
                    this.busy = false;
                    $f.find('button').prop('disabled', false);
                });
        }

        /**
         * @param {boolean} [removeCurrent] Remove the processed document from the list.
         */
        next(removeCurrent = false) {
            const index = this.documents.findIndex(d => d.id === this.currentId);

            if (removeCurrent && index !== -1) {
                this.documents.splice(index, 1);
            }

            this.renderList();

            if (!this.documents.length) {
                this.loadList();

                return;
            }

            const nextIndex = removeCurrent ? index : index + 1;
            const next = this.documents[nextIndex] || this.documents[0];

            this.openDocument(next.id);
        }

        syncTags() {
            Espo.Ui.notify('Gleiche Tags ab …');

            Espo.Ajax.postRequest('Betreuung/paperless/tagsAbgleichen').then(r => {
                if (r.errors.length) {
                    Espo.Ui.error(`${r.count} abgeglichen, Fehler: ${r.errors.join('; ')}`, true);
                } else {
                    Espo.Ui.success(`${r.count} Personen-Tags abgeglichen`);
                }
            }).catch(xhr => this.handleError(xhr));
        }

        setupWebhook() {
            Espo.Ui.notify('Richte Webhook ein …');

            Espo.Ajax.postRequest('Betreuung/paperless/fristenWebhookEinrichten').then(r => {
                Espo.Ui.success(`Workflow in paperless angelegt. Ziel: ${r.url}`, true);
            }).catch(xhr => this.handleError(xhr));
        }

        handleError(xhr) {
            Espo.Ui.notify(false);

            if (xhr && xhr.getResponseHeader) {
                xhr.errorIsHandled = true;
                Espo.Ui.error(reason(xhr) || `Fehler ${xhr.status}`, true);
            }
        }
    };
});
