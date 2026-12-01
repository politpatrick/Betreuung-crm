/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aufgaben-Panel (Seitenspalte) der betreuten Person wie in EspoCRM, aber über „Betreute Person“ der Aufgabe:
 * zeigt auch Aufgaben, die an ihren Vorgängen hängen, nach Fälligkeit. „+“ legt die Aufgabe weiter an der Person an.
 */
define('betreuung:views/betreuter/panels/aufgaben', ['crm:views/record/panels/tasks'], function (TasksPanel) {

    return class extends TasksPanel {

        // nach Fälligkeit, früheste zuerst; ohne Fälligkeit am Ende (Sortierung „dateUpcoming“ von EspoCRM)
        orderBy = 'dateUpcoming'
        orderDirection = 'asc'

        setup() {
            super.setup();

            this.link = 'aufgaben';
            this.url = `${this.model.entityType}/${this.model.id}/aufgaben`;

            // Die Liste entsteht asynchron; je nachdem ob schon vorhanden, hier oder beim Anlegen umstellen.
            if (this.collection) {
                this.collection.url = this.url;
            }

            this.listenTo(this.model, 'update-related:tasks', () => this.collection && this.collection.fetch());
        }

        actionCreateTask() {
            // Neue Aufgaben weiter über die Verknüpfung „Bezieht sich auf“ an der Person anlegen
            this.link = 'tasks';
            super.actionCreateTask();
            this.link = 'aufgaben';
        }
    };
});
