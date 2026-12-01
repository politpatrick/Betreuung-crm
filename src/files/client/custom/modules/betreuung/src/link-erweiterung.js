/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Gemeinsame Erweiterung für Verknüpfungsfelder (einfach und mehrfach): grauer Zusatz in den Vorschlägen
 * (auswahl-zusatz) und „+“ zum Anlegen fehlender Einträge (anlegen). Genutzt von den globalen Feldansichten und von
 * Feldern, die in EspoCRM eine eigene Ansicht haben (z. B. Institutionen eines Kontakts).
 */
define('betreuung:link-erweiterung', ['betreuung:auswahl-zusatz', 'betreuung:anlegen'], function (Zusatz, Anlegen) {

    return {
        /** @param {boolean} mehrfach Mehrfachauswahl (link-multiple und Ableitungen) */
        erweitern(Feld, mehrfach) {
            return class extends Feld {

                setup() {
                    super.setup();

                    if (mehrfach) {
                        // Mehrfachauswahl liest die Liste direkt (ohne Getter)
                        this.mandatorySelectAttributeList = Zusatz.attribute(
                            this.mandatorySelectAttributeList ?? (this.panelDefs || {}).selectMandatoryAttributeList,
                            this.foreignScope);
                    }

                    Anlegen.einschalten(this);
                }

                getMandatorySelectAttributeList() {
                    const basis = super.getMandatorySelectAttributeList
                        ? super.getMandatorySelectAttributeList() : this.mandatorySelectAttributeList;

                    return mehrfach ? basis : Zusatz.attribute(basis, this.foreignScope);
                }

                getCreateAttributes() {
                    return {...(super.getCreateAttributes() ?? {}),
                        ...Anlegen.attribute(this, mehrfach ? this.$element : this.$elementName)};
                }

                afterRender() {
                    super.afterRender();

                    if (this.isEditMode()) {
                        Zusatz.anzeigen(this, mehrfach ? this.$element : this.$elementName);
                    }
                }
            };
        },
    };
});
