/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Standardansicht für Felder vom Typ „link-multiple“: grauer Zusatz und „+“ (siehe link-erweiterung).
 */
define('betreuung:views/fields/link-multiple', ['views/fields/link-multiple', 'betreuung:link-erweiterung'], function (Feld, Erweiterung) {

    return Erweiterung.erweitern(Feld, true);
});
