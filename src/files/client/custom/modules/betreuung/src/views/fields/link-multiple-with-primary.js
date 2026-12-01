/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Mehrfachverknüpfung mit Hauptkontakt (z. B. Kontakte eines Vorgangs): grauer Zusatz und „+“.
 */
define('betreuung:views/fields/link-multiple-with-primary', ['views/fields/link-multiple-with-primary', 'betreuung:link-erweiterung'], function (Feld, Erweiterung) {

    return Erweiterung.erweitern(Feld, true);
});
