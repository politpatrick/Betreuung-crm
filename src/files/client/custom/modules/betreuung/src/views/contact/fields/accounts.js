/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Institutionen eines Kontakts (EspoCRM-Ansicht mit Rolle je Institution): grauer Zusatz und „+“.
 */
define('betreuung:views/contact/fields/accounts', ['crm:views/contact/fields/accounts', 'betreuung:link-erweiterung'], function (Feld, Erweiterung) {

    return Erweiterung.erweitern(Feld, true);
});
