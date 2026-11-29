# Betreuung – EspoCRM-Erweiterung

Akten und Fristen für die rechtliche Betreuung, für Büros mit mehreren Mitarbeitenden.

Getestet mit EspoCRM 9.3.11. Die genutzten APIs sind mit dem Quellcode von 10.1.4 abgeglichen.

## Installieren

Noch kein EspoCRM? Testinstallation auf dem Mac (Homebrew, ohne Docker):
`bash tools/install-espocrm-macos.sh`, danach den Web-Installer unter http://localhost:8090 durchlaufen.

1. Datenbank sichern: `mariadb-dump espocrm > espocrm-backup.sql`
2. In EspoCRM: **Administration → Erweiterungen → Hochladen**, dann `dist/betreuung-1.5.0.zip` auswählen und auf **Installieren** klicken.
   Alternativ über die Kommandozeile im EspoCRM-Ordner:
   `php command.php extension --file=/pfad/zu/betreuung-1.5.0.zip`
3. Den Browser mit Cmd+Shift+R neu laden.

**Wer vorher `espocrm-betreuung.php` benutzt hat:** Dieses Skript legt die Entität `CBetreuter` mit `c`-Feldern
(`cVorgangsart`, `cFristart`, `cRolle`, `cInstitutionsart`) an, die Erweiterung dagegen `Betreuter`. Die Reste des
Skripts liegen unter `custom/Espo/Custom` und **haben Vorrang vor der Erweiterung**. Typische Folgen:
am Vorgang fehlt das Feld *Betreute Person* (dann lässt sich kein Vorgang speichern), statt der Felder der
Erweiterung erscheinen die alten, nach erledigtem Jahresbericht entsteht keine Folgefrist, und bei Aufgaben,
Terminen, Anrufen und E-Mails fehlt die betreute Person unter *Bezieht sich auf*.

**Nicht `php espocrm-betreuung.php --entfernen` benutzen.** Das Skript löscht Rollen und Team nach Namen, also auch
die gleichnamigen der Erweiterung. Außerdem setzt es die Navigation zurück und leert die Aufgaben-Formel. Die
Layouts des Skripts entfernt es nicht.

Stattdessen von Hand im EspoCRM-Ordner aufräumen:

1. Sichern: `mariadb-dump espocrm > vor-bereinigung.sql` und `tar -czf custom-vor-bereinigung.tgz custom/Espo/Custom`
2. Unter `custom/Espo/Custom/` löschen:
   - alles mit `CBetreuter` im Namen: `Controllers/CBetreuter.php`, `Resources/metadata/*/CBetreuter.json`,
     `Resources/i18n/*/CBetreuter.json`, `Resources/layouts/CBetreuter/`
   - die Layouts `Resources/layouts/{Case,Account,Contact,Task}/` (sie enthalten die `c`-Felder)
   - `Resources/metadata/formula/Task.json` (alte Formel mit `cFristart`)
   - in `Resources/metadata/entityDefs/{Case,Account,Contact,Task,Document,Call,Meeting,Email}.json`,
     `Resources/metadata/clientDefs/*.json` und `Resources/i18n/{de_DE,en_US}/*.json` alle Einträge, die mit `c` +
     Großbuchstaben beginnen (`cVorgangsart`, `cBetreute` …) oder auf `CBetreuter` verweisen, dazu
     `fields.parent` in Task, Call, Meeting und Email. Leere Dateien ganz löschen. **Behalten:**
     `fields.vorgangsart` bzw. `fields.fristart` in `Case.json`/`Task.json`, falls du über **+** eigene Werte ergänzt hast.
3. In der Datenbank:
   ```sql
   DELETE FROM note WHERE parent_type = 'CBetreuter' OR related_type = 'CBetreuter';
   DROP TABLE c_betreuter_dokument, c_betreuter_institution, c_betreuter_kontakt, c_betreuter;
   ALTER TABLE `case` DROP COLUMN c_vorgangsart, DROP COLUMN c_betreuter_id;
   ALTER TABLE account DROP COLUMN c_institutionsart;
   ALTER TABLE contact DROP COLUMN c_rolle;
   ALTER TABLE task DROP COLUMN c_fristart;
   ```
   Vorher prüfen, ob in `c_betreuter` oder den `c_`-Spalten noch Daten stehen, die du übernehmen willst.
4. `php command.php rebuild` und den Browser mit Cmd+Shift+R neu laden.

Rollen, Team und die Bezeichnungen „Institution“ und „Vorgang“ bleiben dabei bestehen. Die Erweiterung nutzt sie weiter.

## Inhalt

| Bereich | Was |
|---|---|
| **Betreute Personen** (neu) | Geburtsdatum, Aktenzeichen, Status, Bestellt am, Überprüfung spätestens bis, Aufgabenkreise, Einwilligungsvorbehalt (+ Umfang), Wohnform, Vergütung |
| Verknüpfungen | Betreuungsgericht, Institutionen, Kontaktpersonen, Vorgänge, Dokumente; Aufgaben, Termine, Anrufe und E-Mails können der Person zugeordnet werden |
| Institution (= Firma) | Feld *Art der Institution* (Gericht, Jobcenter, Krankenkasse …) |
| Kontakt | Feld *Rolle* (Angehörige/r, Arzt/Ärztin, Sachbearbeiter/in …) |
| Vorgang (= Fall) | Eine **Angelegenheit** der Person, z. B. „Haftpflichtversicherung“. Feld *Vorgangsart* als Bereich (Gesundheitssorge, Versicherungen, Wohnen …; die alten Arten wie Antrag oder Widerspruch bleiben wählbar). Panel *Schriftstücke* mit allen zugeordneten paperless-Dokumenten. Jeder Vorgang gehört zu einer betreuten Person (Pflichtfeld *Betreute Person*; ältere Vorgänge ohne Person verlangen es beim nächsten Speichern) und erscheint dort in der Liste *Vorgänge*, offene wie abgeschlossene |
| Aufgabe | Feld *Fristart* |
| Rollen | *Betreuer/in* (eigenes Team), *Büro/Verwaltung* (alles), *Nur lesen (Vertretung/Praktikum)* |
| Team | *Vertretungsgruppe A* als Beispiel |
| **Offene Fristen** (neu in 1.4) | Panel an der betreuten Person: alle offenen Aufgaben der Person **und ihrer Vorgänge**, nach Fälligkeit, Überfälliges rot |
| **Fristen beim Einlesen** (neu in 1.3) | Bescheide mit Rechtsbehelfsbelehrung erzeugen sofort eine Widerspruchsfrist als Aufgabe (paperless-Webhook) |
| **Schriftstücke** (neu in 1.2) | Panel an der betreuten Person: alle ihr zugeordneten paperless-Dokumente, Volltextsuche, PDF-Vorschau |
| **Posteingang** (neu in 1.1) | Scans aus paperless-ngx nacheinander einer Person zuordnen, mit Vorgang und Frist (siehe unten) |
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
    Tools/Paperless/                   API-Client, Personen-Tags
    Tools/Posteingang/Service.php      Liste, Vorschläge, Zuordnen
    Api/, EntryPoints/, Hooks/         Endpunkte, PDF-Vorschau, Tag-Abgleich
src/files/client/custom/modules/betreuung/src/
                                       Posteingang-Seite, Panel Schriftstücke (JavaScript)
src/scripts/AfterInstall.php           Rollen, Team, Navigation (idempotent)
src/scripts/AfterUninstall.php         entfernt nur den Menüeintrag
    Tools/Fristen/                     Fristrechner, Webhook
build.sh                               erzeugt dist/betreuung-<version>.zip
tests/fristrechner-test.php            Tests der Fristberechnung: php tests/fristrechner-test.php
tests/dokumentdatum-test.php           Tests der Datumserkennung: php tests/dokumentdatum-test.php
tools/install-espocrm-macos.sh         EspoCRM-Testinstallation auf macOS
tools/install-paperless-macos.sh       paperless-ngx ohne Docker auf macOS (Apple Silicon)
tools/trennblatt-patcht.pdf            Trennblatt für Massenscans (Barcode PATCHT)
```

Vor jeder neuen Version die Versionsnummer in `src/manifest.json` erhöhen und `./build.sh` ausführen.
Installiert wird über die vorhandene Version (Upgrade). Dabei bleiben die Daten erhalten.

## Posteingang mit paperless-ngx

paperless-ngx bleibt das Dokumentenarchiv mit Texterkennung, EspoCRM bleibt die Akte. Der **Posteingang**
in EspoCRM zeigt alle Dokumente, die in paperless das Posteingangs-Tag tragen, und lässt sie dich nacheinander abarbeiten:

- **Vorschau:** Links steht die Liste, in der Mitte die PDF und rechts das Formular.
- **Personenvorschlag:** paperless schlägt die Person vor, erkennbar an ★. Die Erkennung läuft über Aktenzeichen oder Namen im Text.
- **Formular:** Absender, Dokumenttyp, Dokumentdatum und Titel. Fehlt ein Absender oder Dokumenttyp, legst du ihn mit **+** direkt in paperless an. Optional legst du einen **neuen Vorgang** an oder wählst einen **bestehenden**, und optional eine **Frist** als Aufgabe. Für die Frist gibt es Vorschläge aus dem Datum im Schreiben plus einen Monat.
- **Dokumentdatum:** wird aus dem Text gelesen. Vorrang haben „Datum: …“ und „Ort, den …“; Geburtsdaten, Bezüge wie „Ihr Schreiben vom …“ und künftige Daten zählen nicht. Ohne Treffer gilt das Datum aus paperless. Änderst du das Datum, wird die Widerspruchsfrist neu berechnet. Eine beim Einlesen schon angelegte Frist bleibt stehen; weicht sie ab, erscheint ein Hinweis mit dem neuen Fristende zum Anklicken.
- **Titelvorschlag:** Der Titel entsteht aus Dokumenttyp, Absender, Angelegenheit des Vorgangs und Datum, z. B. „Beitragsrechnung HUK-Coburg – Haftpflichtversicherung vom 12.11.2026“. Ein neuer Vorgang beginnt mit dem Absender, dahinter tippst du die Angelegenheit, z. B. „HUK-Coburg – Haftpflichtversicherung“. Wechselst du den Absender, wird nur der vordere Teil ersetzt. Sobald du ein Feld selbst änderst, bleibt es so; „Vorschlag übernehmen“ setzt den Titel zurück.
- **Angelegenheiten:** Wählst du einen bestehenden oder neuen Vorgang, wird das Schriftstück dort abgelegt und erscheint im Panel *Schriftstücke* des Vorgangs, weiterhin auch bei der Person. paperless merkt sich das im Dokumentfeld *EspoCRM-Vorgang*, das beim ersten Mal angelegt wird. Fehlt eine Vorgangsart oder Fristart, legst du sie mit **+** für alle an. Umbenennen oder löschen kann sie nur ein Admin im Entity Manager (Fall → Vorgangsart bzw. Aufgabe → Fristart); ab der ersten Ergänzung gilt die eigene Liste, auch bei späteren Updates.
- **Zuordnen & weiter** (Strg/Cmd + Enter) setzt in paperless das Tag der Person und nimmt das Dokument aus dem Posteingang. In EspoCRM entstehen dabei Vorgang und Frist im Team der Person, dazu ein Eintrag im Verlauf mit Link zum Dokument. Danach öffnet sich das nächste Dokument.

### Einrichten

1. **paperless-ngx installieren** auf dem Mac (Apple Silicon, macOS 14+) mit `bash tools/install-paperless-macos.sh`. Danach http://localhost:8000 öffnen und das Admin-Konto anlegen.
2. **API-Token erzeugen:** In paperless oben rechts auf das Profil, dann *API-Auth-Token*, dann erzeugen und kopieren.
3. **Verbindung herstellen:** In EspoCRM unter **Administration → Integrationen → paperless-ngx** auf *Aktiv* setzen. Als Adresse `http://127.0.0.1:8000` eintragen, dazu den Token. Als Adresse für Links im Browser `http://localhost:8000` eintragen.
4. **Personen-Tags anlegen:** Im **Posteingang** als Admin einmal auf **Personen-Tags abgleichen** klicken. Neue oder geänderte Personen werden danach automatisch abgeglichen.
5. **Rechte:** Die Rollen *Betreuer/in* und *Büro/Verwaltung* sehen den Posteingang, *Nur lesen* nicht. Gesteuert wird das über den Schalter *Posteingang* in der Rolle.

### Widerspruchsfristen automatisch beim Einlesen

Bescheide sollen nicht erst dann eine Frist bekommen, wenn jemand den Posteingang abarbeitet. Deshalb gilt ab Version 1.3:
Sobald paperless ein Dokument mit **Rechtsbehelfsbelehrung** einliest, ruft ein paperless-Workflow EspoCRM auf. EspoCRM legt dann sofort eine Aufgabe **„Widerspruchsfrist prüfen“** an.

**So wird die Frist berechnet:**

| Schritt | Regel |
|---|---|
| Bekanntgabe | 4. Tag nach dem Bescheiddatum (§ 37 Abs. 2 SGB X). Als Tag der Aufgabe zur Post wird das Bescheiddatum angenommen. |
| Fristende | 1 Monat ab Bekanntgabe (§ 84 Abs. 1 SGG). Ende am Tag gleicher Zahl, fehlt dieser Tag im Monat, am Monatsende (§ 64 Abs. 2 SGG). |
| Wochenende/Feiertag | Fällt das Ende auf Samstag, Sonntag oder einen bundesweiten Feiertag, verschiebt es sich auf den nächsten Werktag (§ 64 Abs. 3 SGG). |
| Vorfrist | 7 Tage vor Fristende. Im Kalender ist sie als Beginn der Aufgabe eingetragen. |

**Grenzen der Berechnung, deshalb heißt die Aufgabe „prüfen“:**
- **Landesfeiertage** werden nicht berücksichtigt. Die berechnete Frist liegt dadurch höchstens früher als die echte, nie später.
- **Bekanntgabe am Wochenende:** Fällt der vierte Tag auf ein Wochenende, wird er nicht verschoben. Auch das ergibt im Zweifel die frühere, also sicherere Frist.
- Ein **abweichender Zugang**, eine **Zustellung** oder eine **Bekanntgabe im Ausland** (dort beträgt die Frist drei Monate) erkennt die Berechnung nicht. Dasselbe gilt für Belehrungen, die etwas anderes verlangen, etwa **Klage statt Widerspruch**.
- Die Berechnung passt zum Sozialrecht (SGG, SGB X). Für andere Verfahren, etwa nach VwGO, im Einzelfall prüfen.

**Zuständigkeit:**
- Ordnet paperless den Bescheid eindeutig einer betreuten Person zu (über deren Tag), hängt die Aufgabe an der Person. Sie liegt dann bei deren Betreuer/in, im Team der Person.
- Erkennt paperless keine Person, entsteht die Aufgabe ohne Team. Dann sehen sie nur **Büro/Verwaltung** und Admins. Mindestens eine Person mit dieser Rolle muss solche Aufgaben im Blick haben.

**Im Posteingang:**
- Dokumente mit automatischer Frist tragen in der Liste ein Uhr-Symbol.
- Beim Öffnen ist die Frist vorbefüllt. **Zuordnen** bestätigt sie, gegebenenfalls korrigiert, und hängt sie an Person und Vorgang. Dabei entsteht keine zweite Aufgabe.
- Entfernst du das Häkchen bei **Frist anlegen**, wird die automatische Aufgabe *abgebrochen* und mit einem Vermerk versehen.
- Die Datumsvorschläge im Formular nutzen dieselbe Berechnung.

**Einrichten**, einmalig als Admin:
1. Unter Administration → Integrationen → paperless-ngx die **EspoCRM-Adresse für paperless** prüfen, zum Beispiel `http://localhost:8090`. Ist sie leer, gilt die Site-URL.
2. Im **Posteingang** auf **Fristen-Webhook einrichten** klicken. Das legt in paperless den Workflow *EspoCRM: Widerspruchsfristen* samt geheimem Schlüssel an.
   Erneutes Klicken ersetzt den Workflow. Die Erkennungsregel lässt sich in paperless unter *Workflows* anpassen.

**Sicherheitsnetz:** paperless wiederholt einen Webhook nur, wenn EspoCRM mit einem Fehler antwortet. War EspoCRM gar nicht erreichbar, etwa direkt nach einem Neustart, versucht paperless es nicht erneut.
Deshalb prüft der geplante Job **„Betreuung: Widerspruchsfristen nachholen“** alle 15 Minuten die Posteingangs-Dokumente der letzten 60 Tage mit derselben Regel und legt fehlende Fristen nach. Solche Fristen tragen in der Beschreibung den Vermerk „Abgleich, Webhook war nicht angekommen“.
Voraussetzung ist der **Cron** von EspoCRM. Läuft er nicht, fehlt das Sicherheitsnetz.

Der Webhook überträgt nur die Dokumentnummer. Alles Weitere liest EspoCRM selbst über die paperless-API.
Ohne den geheimen Schlüssel lehnt EspoCRM jeden Aufruf ab, und ein doppelter Aufruf erzeugt keine zweite Aufgabe.

### Offene Fristen an der betreuten Person

Das Panel **Offene Fristen** steht ganz oben unter der Detailansicht der Person. Es zeigt alle offenen Aufgaben, die direkt an der Person hängen, **und** alle, die an einem ihrer **Vorgänge** hängen. Das eingebaute Aufgaben-Panel von EspoCRM zeigt nur die direkten.

- **Sortierung:** nach Fälligkeit, ohne Datum ans Ende.
- **Farben:** Überfälliges steht **rot**, alles in den nächsten 7 Tagen **orange**. Eine laufende Vorfrist wird angezeigt.
- **✓** hakt eine Aufgabe ab. Bei Jahresbericht und Rechnungslegung entsteht dabei wie gewohnt die Folgefrist.
- **Rechte:** Die Rolle *Nur lesen* sieht die Fristen, kann aber nichts abhaken. Aufgaben, die jemand nicht lesen darf, werden nur gezählt, nicht gezeigt.

### Schriftstücke an der betreuten Person

Unten in der Detailansicht jeder betreuten Person zeigt das Panel **Schriftstücke** alle Dokumente, die in paperless ihr Tag tragen, das neueste zuerst. Zu jedem Dokument stehen Datum, Titel, Absender und Typ da.

- **Volltextsuche** über Titel und erkannten Text, nur in den Dokumenten dieser Person.
- **Titel anklicken** öffnet die PDF in einem neuen Tab. Das Pfeil-Symbol öffnet das Dokument in paperless.
- Dokumente, die noch im Posteingang liegen, sind entsprechend markiert.

**Wer was sehen darf:** Das Panel und die PDF-Vorschau folgen den Team-Rechten der Person. Die Rolle *Nur lesen* sieht die Schriftstücke ihres Teams, den Posteingang aber nicht. Noch nicht zugeordnete Dokumente im Posteingang sieht jede Person mit Posteingangs-Recht. Hat paperless ein Dokument schon einer Person zugeordnet, sehen es nur Mitarbeitende, die diese Person auch sehen dürfen.

**Datenschutz:** Die Team-Rechte gelten nur in EspoCRM. In paperless sieht jedes Konto alle Dokumente ohne Besitzer.
Gib deshalb paperless-Konten nur an Personen, die alle Schriftstücke sehen dürfen, oder richte dort Besitzer und Berechtigungen ein.

Die PDF-Vorschau braucht einen Browser mit PDF-Anzeige. Safari, Chrome und Firefox können das.

### Massenscans

- **Massenscans:** Lege alle Scans in `~/Paperless/consume` ab, auch in Unterordnern. paperless liest sie ein, erkennt den Text und versieht jedes Dokument mit dem Tag „Posteingang“.
- **Stapel trennen:** Druck `tools/trennblatt-patcht.pdf` aus und leg es zwischen die Schreiben. paperless teilt den Stapel an dieser Stelle und entfernt das Trennblatt.

Ohne Docker ist paperless-ngx auf macOS nicht offiziell unterstützt. Bei Problemen helfen zuerst die Logs in `~/Paperless/logs` weiter.

**Meldung „Python wurde unerwartet beendet“ bzw. `WorkerLostError` im `worker.log`:** Der Hintergrund-Worker kann auf macOS keine
Prozesse per `fork()` starten. Das Skript startet ihn deshalb mit `--pool solo`, ab dieser Version.
Eine ältere Installation stellst du so um, ohne neu zu installieren:

```bash
plutil -replace ProgramArguments -json "[\"$HOME/Paperless/app/.venv/bin/celery\",\"--app\",\"paperless\",\"worker\",\"--loglevel\",\"INFO\",\"--pool\",\"solo\"]" ~/Library/LaunchAgents/de.betreuung.paperless.worker.plist
bash tools/install-paperless-macos.sh --start
```

Der Hinweis im `web.log`, dass `data/index` fehlt, verschwindet mit dem ersten eingelesenen Dokument.

## Lizenz

Copyright (c) 2026 Patrick

Diese Erweiterung ist freie Software: Sie können sie unter den Bedingungen der
GNU Affero General Public License, wie von der Free Software Foundation veröffentlicht,
weitergeben und/oder verändern, entweder gemäß Version 3 der Lizenz oder (nach Ihrer Wahl)
jeder späteren Version. Den vollständigen Lizenztext finden Sie in [LICENSE](LICENSE).

Wenn Sie eine veränderte Fassung über ein Netzwerk für andere bereitstellen, müssen Sie
diesen Nutzern den Quellcode Ihrer Fassung zugänglich machen (§ 13 AGPLv3).

SPDX-License-Identifier: AGPL-3.0-or-later
