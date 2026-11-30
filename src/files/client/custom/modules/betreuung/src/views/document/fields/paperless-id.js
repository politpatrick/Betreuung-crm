/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Feld „paperless“ am Dokument: Nummer in paperless mit Links zur PDF-Vorschau und zu paperless selbst.
 */
define('betreuung:views/document/fields/paperless-id', ['views/fields/int'], function (IntField) {

    return class extends IntField {

        detailTemplateContent = `{{#if value}}<a href="?entryPoint=betreuungPaperlessVorschau&id={{value}}" target="_blank"
            rel="noopener" title="PDF aus paperless öffnen"><span class="fas fa-file-pdf"></span> Nr. {{value}} · Vorschau</a>
            {{#if paperlessUrl}} · <a href="{{paperlessUrl}}/documents/{{value}}/details" target="_blank" rel="noopener"
                title="In paperless öffnen (Notizen, Fassungen, Verlauf)">In paperless öffnen <span class="fas fa-external-link-alt fa-sm"></span></a>{{/if}}
            {{#if veraltet}}<span class="text-warning small"> · in EspoCRM gibt es eine neuere Fassung</span>{{/if}}
            {{else}}<span class="text-muted">nicht in paperless</span>{{/if}}`

        listTemplateContent = `{{#if value}}<a href="?entryPoint=betreuungPaperlessVorschau&id={{value}}" target="_blank"
            rel="noopener" title="PDF-Vorschau (Nr. {{value}})"><span class="fas fa-file-pdf"></span></a>
            {{#if paperlessUrl}}&nbsp;<a href="{{paperlessUrl}}/documents/{{value}}/details" target="_blank" rel="noopener"
                title="In paperless öffnen (Nr. {{value}})"><span class="fas fa-external-link-alt"></span></a>{{/if}}{{/if}}`

        data() {
            const m = this.model;

            return {
                value: m.get(this.name),
                paperlessUrl: this.getHelper().getAppParam('betreuungPaperlessUrl'),
                veraltet: !!m.get(this.name) && !!m.get('fileId') && m.get('fileId') !== m.get('paperlessDateiId'),
            };
        }
    };
});
