/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * „Gehört zu“: Wird eine Organisationseinheit angelegt bzw. ihre Organisation gewählt, übernimmt sie Post- und
 * Hausanschrift der Organisation als Vorschlag – nur in Anschriften, die noch ganz leer sind.
 */
define('betreuung:views/account/fields/uebergeordnet', ['betreuung:views/fields/link'], function (Feld) {

    const ANSCHRIFTEN = ['billingAddress', 'shippingAddress'];
    const TEILE = ['Street', 'PostalCode', 'City', 'State', 'Country'];

    return class extends Feld {

        setup() {
            super.setup();

            this.listenTo(this.model, 'change:uebergeordnetId', (model, id) => {
                if (id && this.isEditMode()) {
                    this.anschriftVorschlagen(id);
                }
            });

            // Aus dem Panel „Organisationseinheiten“ angelegt: Organisation ist schon gesetzt
            if (this.model.isNew() && this.model.get('uebergeordnetId')) {
                this.anschriftVorschlagen(this.model.get('uebergeordnetId'));
            }
        }

        anschriftVorschlagen(id) {
            Espo.Ajax.getRequest('Account/' + id).then(org => {
                const werte = {};

                ANSCHRIFTEN
                    .filter(a => TEILE.every(t => !this.model.get(a + t)))
                    .filter(a => TEILE.some(t => org[a + t]))
                    .forEach(a => TEILE.forEach(t => werte[a + t] = org[a + t] || null));

                if (Object.keys(werte).length) {
                    this.model.set(werte);
                    Espo.Ui.success('Anschrift von „' + org.name + '“ übernommen.');
                }
            });
        }
    };
});
