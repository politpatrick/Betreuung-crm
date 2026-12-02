# Panel-Anordnung je Benutzer in den Einstellungen, nicht im Layout-Manager

Welche Panels in welcher Spalte stehen, legt jeder Benutzer je Maskenart selbst fest („Panels anordnen“); gespeichert in
seinen Einstellungen (`Preferences.betreuungPanels`), nicht im Layout-Manager, der für alle gälte. Die Erweiterung
liefert nur die Grundordnung. Die CRM-Reiter von EspoCRM (z. B. Institution: Ereignisse/Firma/Support) sind ersetzt.
Seit 1.9.8 gibt es **thematische Reiter über der ganzen Seite** (beide Spalten): Die Erweiterung gibt je Bereich
Standard-Reiter vor (`clientDefs.<Entität>.betreuungReiter`, Person: Allgemein · Vorgänge & Aufgaben · Dokumente ·
Finanzen), ein Reiter mit `felder: true` zeigt die Feldbereiche; jeder Benutzer kann Panels in „Panels anordnen“ einem
anderen Reiter zuordnen. Die EspoCRM-eigenen Reiter (Feld-Reiter per `tabBreak`, Panel-Reiter der unteren Spalte)
wirken je nur auf einen Teil der Seite und kennen die Seitenspalte nicht; deshalb eine eigene Leiste
(`betreuung:reiter-leiste`), die Panels und Feldbereiche nur aus- und einblendet.
