/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Kontakt: Panels je Benutzer anordnen (beide Spalten).
 */
define('betreuung:views/contact/record/detail', ['crm:views/contact/record/detail'], function (DetailRecordView) {

    return class extends DetailRecordView {

        bottomView = 'betreuung:views/record/detail-bottom-persoenlich'
        sideView = 'betreuung:views/record/detail-side-persoenlich'
    };
});
