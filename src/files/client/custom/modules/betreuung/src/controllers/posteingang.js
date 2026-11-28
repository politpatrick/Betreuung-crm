/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
define('betreuung:controllers/posteingang', ['controller'], function (Controller) {

    return class extends Controller {

        defaultAction = 'index'

        checkAccess() {
            return this.getAcl().check('BetreuungPosteingang');
        }

        actionIndex() {
            this.main('betreuung:views/posteingang', {});
        }
    };
});
