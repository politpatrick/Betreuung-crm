/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Feld „paperless“ am Dokument: Nummer in paperless mit Link zur PDF-Vorschau.
 */
define('betreuung:views/document/fields/paperless-id', ['views/fields/int'], function (IntField) {

    return class extends IntField {

        detailTemplateContent = `{{#if value}}<a href="?entryPoint=betreuungPaperlessVorschau&id={{value}}" target="_blank"
            rel="noopener" title="PDF aus paperless öffnen"><span class="fas fa-file-pdf"></span> Nr. {{value}} · Vorschau</a>
            {{else}}<span class="text-muted">nicht in paperless</span>{{/if}}`

        listTemplateContent = `{{#if value}}<a href="?entryPoint=betreuungPaperlessVorschau&id={{value}}" target="_blank"
            rel="noopener" title="PDF aus paperless öffnen (Nr. {{value}})"><span class="fas fa-file-pdf"></span></a>{{/if}}`

        data() {
            return {value: this.model.get(this.name)};
        }
    };
});
