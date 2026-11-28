# Betreuung – EspoCRM-Erweiterung

Akten und Fristen für die rechtliche Betreuung, für Büros mit mehreren Mitarbeitenden.

Getestet mit EspoCRM 9.3.11. Die genutzten APIs sind mit dem Quellcode von 10.1.4 abgeglichen.

## Installieren

Noch kein EspoCRM? Testinstallation auf dem Mac (Homebrew, ohne Docker):
`bash tools/install-espocrm-macos.sh`, danach den Web-Installer unter http://localhost:8090 durchlaufen.

1. Datenbank sichern: `mariadb-dump espocrm > espocrm-backup.sql`
2. In EspoCRM: **Administration → Erweiterungen → Hochladen**, dann `dist/betreuung-1.0.2.zip` auswählen und auf **Installieren** klicken.
   Alternativ über die Kommandozeile im EspoCRM-Ordner:
   `php command.php extension --file=/pfad/zu/betreuung-1.0.2.zip`
3. Den Browser mit Cmd+Shift+R neu laden.

**Wer vorher `espocrm-betreuung.php` benutzt hat:** Dieses Skript legt die Entität `CBetreuter` mit `c`-Feldern an, die Erweiterung dagegen `Betreuter`. Beides läuft parallel. Entferne zuerst die Skript-Variante mit `php espocrm-betreuung.php --entfernen` (das löscht auch deren Testdaten).

## Inhalt

| Bereich | Was |
|---|---|
| **Betreute Personen** (neu) | Geburtsdatum, Aktenzeichen, Status, Bestellt am, Überprüfung spätestens bis, Aufgabenkreise, Einwilligungsvorbehalt (+ Umfang), Wohnform, Vergütung |
| Verknüpfungen | Betreuungsgericht, Institutionen, Kontaktpersonen, Vorgänge, Dokumente; Aufgaben, Termine, Anrufe und E-Mails können der Person zugeordnet werden |
| Institution (= Firma) | Feld *Art der Institution* (Gericht, Jobcenter, Krankenkasse …) |
| Kontakt | Feld *Rolle* (Angehörige/r, Arzt/Ärztin, Sachbearbeiter/in …) |
| Vorgang (= Fall) | Feld *Vorgangsart* (Antrag, Widerspruch, Klage …) |
| Aufgabe | Feld *Fristart* |
| Rollen | *Betreuer/in* (eigenes Team), *Büro/Verwaltung* (alles), *Nur lesen (Vertretung/Praktikum)* |
| Team | *Vertretungsgruppe A* als Beispiel |
| Navigation | Auf Betreuung zugeschnitten. Wird nur bei der Erstinstallation gesetzt. Steht die Zeitzone dabei noch auf UTC, wird Europe/Berlin eingestellt, und der Wochenbeginn wird Montag. |

### Fristen-Automatik

- **Erstes Eintragen von „Bestellt am“:** Es entstehen vier Aufgaben: Vermögensverzeichnis (+1 Monat), Anfangsbericht (+3 Monate), Jahresbericht (+12 Monate) und Rechnungslegung (+12 Monate).
- **„Überprüfung spätestens bis“:** Es entsteht eine Aufgabe drei Monate vor diesem Datum.
- **Jahresbericht oder Rechnungslegung erledigt:** Die Aufgabe fürs Folgejahr wird automatisch angelegt.

Die Zeiträume sind Vorschläge. Maßgeblich ist, was das Gericht festlegt. Anpassen kannst du sie unter
**Administration → Entity Manager → Betreute Person → Formel**. Deine Änderung überschreibt dann die
Formel aus der Erweiterung, auch bei späteren Updates. Dasselbe gilt für die Formel von *Aufgabe*.

## Benutzer einrichten

1. Lege unter **Administration → Teams** pro Vertretungsgruppe ein Team an.
2. Weise unter **Administration → Benutzer** jedem Mitarbeitenden eine Rolle und ein Team zu, und **setze dieses Team als Standard-Team.** Ohne Standard-Team lehnt EspoCRM das Anlegen ab („Assignment failure“).
3. Betreuer/in und Vertretung kommen ins selbe Team. Betreute Personen ordnest du diesem Team zu.

Die Rollen regeln die Bereiche der Erweiterung. Für den Echtbetrieb solltest du unter
Administration → Einstellungen den **strengen ACL-Modus** einschalten und die Rollen um die übrigen
Bereiche ergänzen. Sonst haben nicht geregelte Bereiche (z. B. Leads) vollen Zugriff.

## Deinstallieren

Unter **Administration → Erweiterungen → Betreuung → Deinstallieren**. Dabei verschwinden Felder, Formeln und Layouts aus der Oberfläche.

**Erhalten bleiben bewusst** die Datenbanktabellen, die Rollen und das Team. Nach einer erneuten Installation sind alle Datensätze samt Team-Zuordnung wieder da.

## Entwickeln

```
src/manifest.json                      Name, Version, Voraussetzungen
src/files/custom/Espo/Modules/Betreuung/
    Controllers/Betreuter.php
    Resources/metadata/…               Entität, Felder, Beziehungen, Formeln
    Resources/layouts/…                Detail- und Listenansichten
    Resources/i18n/de_DE, en_US        Bezeichnungen
src/scripts/AfterInstall.php           Rollen, Team, Navigation (idempotent)
src/scripts/AfterUninstall.php         entfernt nur den Menüeintrag
build.sh                               erzeugt dist/betreuung-<version>.zip
tools/install-espocrm-macos.sh         EspoCRM-Testinstallation auf macOS
tools/install-paperless-macos.sh       paperless-ngx ohne Docker auf macOS (Apple Silicon)
tools/trennblatt-patcht.pdf            Trennblatt für Massenscans (Barcode PATCHT)
```

Vor jeder neuen Version die Versionsnummer in `src/manifest.json` erhöhen und `./build.sh` ausführen.
Installiert wird über die vorhandene Version (Upgrade). Dabei bleiben die Daten erhalten.

## paperless-ngx (Dokumentenarchiv)

Die Anbindung an paperless-ngx ist in Arbeit. Testinstallation auf dem Mac (Apple Silicon, macOS 14+):
`bash tools/install-paperless-macos.sh`. Danach http://localhost:8000 öffnen und das Admin-Konto anlegen.

- **Massenscans:** Lege alle Scans in `~/Paperless/consume` ab, auch in Unterordnern. paperless liest sie ein, erkennt den Text und versieht jedes Dokument mit dem Tag „Posteingang“.
- **Stapel trennen:** Druck `tools/trennblatt-patcht.pdf` aus und leg es zwischen die Schreiben. paperless teilt den Stapel an dieser Stelle und entfernt das Trennblatt.

Ohne Docker ist paperless-ngx auf macOS nicht offiziell unterstützt. Bei Problemen helfen zuerst die Logs in `~/Paperless/logs` weiter.

## Lizenz

Copyright (c) 2026 Patrick

Diese Erweiterung ist freie Software: Sie können sie unter den Bedingungen der
GNU Affero General Public License, wie von der Free Software Foundation veröffentlicht,
weitergeben und/oder verändern, entweder gemäß Version 3 der Lizenz oder (nach Ihrer Wahl)
jeder späteren Version. Den vollständigen Lizenztext finden Sie in [LICENSE](LICENSE).

Wenn Sie eine veränderte Fassung über ein Netzwerk für andere bereitstellen, müssen Sie
diesen Nutzern den Quellcode Ihrer Fassung zugänglich machen (§ 13 AGPLv3).

SPDX-License-Identifier: AGPL-3.0-or-later
