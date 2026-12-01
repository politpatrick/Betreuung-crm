/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „Bezieht sich auf“ (Aufgaben, Termine, Anrufe, E-Mails): bei Vorgängen die betreute Person in Grau.
 */
define('betreuung:views/fields/bezieht-sich-auf', ['views/fields/link-parent', 'betreuung:vorgang-person'], function (LinkParent, VorgangPerson) {

    return class extends LinkParent {

        getMandatorySelectAttributeList() {
            return VorgangPerson.attribute(super.getMandatorySelectAttributeList(), this.foreignScope);
        }

        afterRender() {
            super.afterRender();

            if (this.isEditMode()) {
                VorgangPerson.anzeigen(this);
            }
        }
    };
});
