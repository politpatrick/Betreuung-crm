/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Verknüpfung zu einem Vorgang: Autovervollständigung mit der betreuten Person in Grau.
 */
define('betreuung:views/fields/vorgang', ['views/fields/link', 'betreuung:vorgang-person'], function (Link, VorgangPerson) {

    return class extends Link {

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
