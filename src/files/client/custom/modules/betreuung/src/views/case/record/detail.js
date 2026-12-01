/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Detailansicht des Vorgangs (wie in EspoCRM): Panels in der persönlichen Anordnung des Benutzers.
 */
define('betreuung:views/case/record/detail', ['crm:views/case/record/detail'], function (CaseDetailRecordView) {

    return class extends CaseDetailRecordView {

        bottomView = 'betreuung:views/record/detail-bottom-persoenlich'
        sideView = 'betreuung:views/record/detail-side-persoenlich'
    };
});
