# Panel-Anordnung je Benutzer in den Einstellungen, nicht im Layout-Manager

Welche Panels in welcher Spalte stehen, legt jeder Benutzer je Maskenart selbst fest („Panels anordnen“); gespeichert in
seinen Einstellungen (`Preferences.betreuungPanels`), nicht im Layout-Manager, der für alle gälte. Die Erweiterung
liefert nur die Grundordnung. Die CRM-Reiter von EspoCRM (z. B. Institution: Ereignisse/Firma/Support) sind ersetzt.
Seit 1.9.8 kennt die Anordnung **thematische Reiter**: Die Erweiterung gibt je Bereich Standard-Reiter vor
(`clientDefs.<Entität>.betreuungReiter`, z. B. Person: Übersicht, Akte, Adressbuch, Finanzen, Gericht), jeder Benutzer
kann Panels in „Panels anordnen“ einem anderen Reiter zuordnen; die Reiter selbst bleiben die von EspoCRM.
