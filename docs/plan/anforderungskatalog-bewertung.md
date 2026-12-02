# Anforderungskatalog: realistische Einschätzung (Stand 2026-12-02)

Bezug: EspoCRM 10.1.4 mit Erweiterung „Betreuung“ 1.8.8, paperless-ngx 3.5.1, ONLYOFFICE Docs 10.0.0.
Bedingung: alles Open Source und kostenlos, sonst selbst gebaut und mit dem bestehenden System verträglich.

**Einstufung**
- **Vorhanden** – im System, ggf. kleine Lücke genannt.
- **Einstellen** – Bordmittel der drei Programme, nur Konfiguration.
- **Bauen S/M/L** – Eigenbau in der Erweiterung (S ≤ ½ Tag, M 1–2 Tage, L mehrere Tage).
- **Extern** – kostenloses Open-Source-Werkzeug neben dem System, mit Übergabe per Datei/Schnittstelle.
- **Außerhalb** – nicht sinnvoll oder nicht frei umsetzbar; mit anderer Software oder organisatorisch lösen.

Angaben „prüfen“ beruhen auf meinem Kenntnisstand und sind vor einer Entscheidung zu bestätigen.

## 1. Stammdaten und Aktenverwaltung

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| Aktenanlage, Fallstatus, Aktenzeichen-Generator | Vorhanden / Bauen S | Status Aktiv/Beendet/Abgegeben/Verstorben vorhanden; „Ruhend“ und „Archiviert“ ergänzen, interne Aktennummer als EspoCRM-Feld „Autonummer“ (Bordmittel). Gerichtliches Aktenzeichen ist schon Feld. |
| Personalien, Staatsangehörigkeit, Familienstand, Wohnform, Sterbedatum | Vorhanden / Bauen S | Name, Geburtsdatum, Anschrift, Wohnform vorhanden; Staatsangehörigkeit, Familienstand, Sterbedatum sind neue Felder. |
| Bestellung, Überprüfung, Betreuungsart, Aufgabenkreise | Vorhanden / Bauen S | Bestellt am, Überprüfung bis, Aufgabenkreise vorhanden; Betreuungsart (vorläufig, endgültig, Verhinderung) als Auswahl + Frist für vorläufige Bestellung. |
| Einwilligungsvorbehalt und Unterbringung mit Fristen | Bauen M | Einwilligungsvorbehalt + Umfang vorhanden, ohne Überprüfungsfrist; Unterbringung/FEM = Objekt **Genehmigung** aus dem Entwicklungsplan (Punkt 7). |
| Gesundheits- und Sozialdaten (Diagnosen, Pflegegrad, GdB, Merkzeichen, Hilfsmittel) | Bauen S–M | Felder bzw. kleines Panel; Diagnosen mit ICD-10-Kode (Nachschlagen über deinen ICF/ICD-MCP möglich). Besonders schutzwürdig: Sichtbarkeit nur fürs Team. |
| Biografie, Angehörige, Bezugspersonen | Vorhanden / Bauen S | Kontaktpersonen und Beschreibung vorhanden; Feld „Biografie“ und Rolle der Bezugsperson (siehe nächste Zeile). |
| Zentrales Adressbuch | Vorhanden | Institutionen, Einheiten, Ansprechpartner, Post-/Hausanschrift, Art der Institution. |
| Rollen je Akte („Hausarzt“, „Heimverwaltung“) | Bauen M | Heute ohne Rolle an der Verknüpfung (nur Betreuungsgericht als eigenes Feld). EspoCRM kann Spalten an Verknüpfungen (wie Rolle bei Kontakt↔Institution) – Rolle je Person↔Institution/Kontakt, Liste mit Telefon/E-Mail. |
| Registerstruktur (Aktenplan) | Vorhanden | Vorgänge mit Vorgangsart als Register; paperless zusätzlich mit Tags/Dokumenttypen. |
| Aktennotizen, Verlauf mit Zeitstempel und Bearbeiter | Vorhanden / Bauen M | Verlauf (Stream) mit Notizen, Zeit, Benutzer vorhanden; Hausbesuche/Telefonate strukturiert = **Persönlicher Kontakt** (Entwicklungsplan Punkt 4). |

## 2. Kommunikation und Dokumente

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| Anbindung Word / LibreOffice | Vorhanden (anders) / Außerhalb | Bearbeiten im Browser mit ONLYOFFICE (Word-Format); Herunterladen und in Word/LibreOffice bearbeiten geht, das Zurückschreiben ist Hochladen. Echte Zwei-Wege-Anbindung an Desktop-Word: außerhalb. |
| Vorlagen mit Platzhaltern, Serienbrief | Vorhanden / Bauen S–M | Briefvorlagen und Berichte mit Platzhaltern vorhanden; Serienbrief an viele Personen/Institutionen auf einmal: Bauen M. |
| Textbausteine | Bauen M–L | Kein freies Bordmittel in ONLYOFFICE; machbar als eigenes ONLYOFFICE-Plugin (offene Plugin-Schnittstelle) oder schlicht als kurze Vorlagen. |
| Faxe | Außerhalb | Fax-Dienst bzw. Fax-Gerät. |
| E-Mail senden/empfangen mit Zuordnung | Einstellen / Bauen S | EspoCRM hat einen E-Mail-Client (IMAP/SMTP), Versand mit Anhängen aus dem Datensatz, Zuordnung über Absenderadresse an Institution/Kontakt; Zuordnung zur betreuten Person über Bezug oder kleine Regel. Anhänge alternativ über paperless-Mailregeln in den Posteingang. Exchange über IMAP/SMTP, nicht MAPI. |
| DMS: Speicherung, Volltext, Formate | Vorhanden / Einstellen | paperless mit OCR und Volltext; DOCX/XLSX/E-Mail (EML) brauchen in paperless die Zusatzdienste **Tika und Gotenberg** (Open Source, Docker) – Einstellen. MSG (Outlook) prüfen. Versionierung: Fassungen aus ONLYOFFICE werden abgelegt, eine echte Versionskette hat paperless nicht. |
| Verschlagwortung, Metadaten | Vorhanden | Dokumenttyp, Absender, Datum, Person, Vorgang; Tags in paperless. |
| Vorschau | Vorhanden | PDF-Vorschau im Panel Schriftstücke. |
| Scanner (TWAIN/WIA) und OCR | Vorhanden (OCR) / Außerhalb (Scanner) | Browser können Scanner nicht ansteuern. Scanner scannt in den Eingangsordner bzw. per Netzwerk-Scan; OCR macht paperless. Das ist die übliche Lösung. |
| Posteingang, Stapel | Vorhanden | Posteingang mit Vorschlägen, Trennblatt für Stapel. Verteilung an Sachbearbeiter über Zuständigkeit der Person. |
| EGVP / beBPo / XJustiz | Außerhalb | Versand braucht ein beBPo-Postfach und zugelassene Software; freie Integration ist nicht realistisch. Ob und ab wann für Berufsbetreuer eine Nutzungspflicht gilt: prüfen (Berufsverband). Machbar wäre später nur: Schriftsatz als PDF aus der Akte für den Versand bereitstellen und Eingänge als Dokument ablegen. |

## 3. Termine, Fristen, Aufgaben

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| Gesetzliche Fristen | Vorhanden / Bauen M | Berichte, Rechnungslegung, Überprüfung, Widerspruch, Vergütung vorhanden; Unterbringung, Einwilligungsvorbehalt, vorläufige Bestellung fehlen (Entwicklungsplan 7, Detailplan Berichtsfristen). |
| Wiedervorlagen mit Erinnerung | Vorhanden / Einstellen | Aufgaben mit Fälligkeit und Erinnerungen (Pop-up, E-Mail) sind EspoCRM-Bordmittel; Vertretung über Teams. Priorität ist Feld. |
| Aufgaben an Mitarbeitende mit Status | Vorhanden | Zuständig, Team, Status. |
| Gruppen- und Einzelkalender | Vorhanden | EspoCRM-Kalender mit Team-Ansicht; Ressourcen (Räume, Auto) nicht vorgesehen. |
| Abgleich mit Outlook/Exchange, CalDAV/ICS | Bauen S–M / Außerhalb | Kostenlose Zwei-Wege-Synchronisation gibt es in EspoCRM nicht (Google/Outlook-Sync sind Kaufmodule – prüfen). Realistisch: eigener **ICS-Abo-Link** je Benutzer (nur lesen, Bauen S–M) für Handy/Outlook. |
| Zeit- und Leistungserfassung | Bauen S–M | Termine/Anrufe haben Dauer; Tätigkeitsart und Auswertung je Akte ergänzen. Für die Pauschalvergütung nicht nötig, aber für Statistik/Belastung nützlich. |

## 4. Vermögen und Rechnungslegung

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| Online-Banking FinTS/HBCI | Extern | Freie Werkzeuge: **Hibiscus** (Jameica, GPL), **AqBanking**, **python-fints** (für eigenen Abruf ist eine kostenlose Produkt-Registrierung bei der Deutschen Kreditwirtschaft nötig). Eigener Abruf in EspoCRM wäre L und sicherheitskritisch (PINs/TANs). Empfehlung: Banking extern, Umsätze als CSV/CAMT übergeben. |
| Überweisungen, Sammel-/Dauerauftrag, TAN | Außerhalb / Extern | Nicht selbst bauen (Haftung, TAN-Verfahren). Hibiscus kann SEPA inkl. Sammelüberweisung; sonst Online-Banking der Bank. |
| Automatikkontierung | Extern / Bauen M | Hibiscus kann Umsätze nach Regeln Kategorien zuordnen (prüfen). Alternativ Import in EspoCRM mit eigenen Regeln: Bauen M. |
| Belegverknüpfung | Bauen M | Umsatz ↔ paperless-Dokument verknüpfen, wenn Umsätze in EspoCRM liegen; sonst Belegnummer/ASN von paperless im Verwendungszweck/Notiz. |
| Kassenbuch, Taschengeld, Quittungen | Bauen M | Eigenes kleines Kassenbuch je Person mit Quittung als PDF; oder Tabellenvorlage in ONLYOFFICE (S). Heim-Taschengeldkonten führt oft das Heim. |
| Vermögensverzeichnis § 1835 | Bauen M | Vermögenswerte je Person (Entwicklungsplan Punkt 10) + Ausgabe als Brief/Tabelle. Gerichte haben teils eigene Formulare – vorher klären, ob ausfüllbares Landesformular gefordert ist. |
| Rechnungslegung § 1865 | Bauen M–L / Extern | Mit Umsätzen aus Hibiscus (CSV) in ONLYOFFICE-Tabellenvorlage: M. Vollautomatisch aus kontierten Umsätzen in EspoCRM: L (setzt Import und Kontierung voraus). |
| Vermögensübersicht für Befreite § 1859 | Bauen S | Ableitung aus Vermögensverzeichnis; nur relevant, wenn befreite Betreuungen geführt werden. |

## 5. Vergütung und Auslagen

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| VBVG-Rechner | Vorhanden | Tabellen, Dauer, mittellos/nicht mittellos, stationär/andere, je Monat. |
| Antragsgenerator mit anteiligen Tagen, Statuswechsel | Vorhanden | Zeitanteilig bei Beginn/Ende (30-Tage-Monat), Status je Monatsende; PDF-Antrag. |
| Aufwendungsersatz, Auslagen, Aufwandspauschale | Vorhanden / Bauen S | Aufwandspauschale (Ehrenamt) vorhanden; Einzelauslagen spielen für Berufsbetreuer in der Pauschale keine Rolle – nur bei Bedarf. |
| Offene Posten, Zahlungsabgleich, Erinnerung | Bauen S | Status Beantragt/Festgesetzt/Bezahlt vorhanden; Aufgabe „Zahlung prüfen“ x Wochen nach Festsetzung ergänzen. Automatischer Abgleich mit Zahlungseingängen erst mit Banking-Import. |
| Entnahme vom Betreutenkonto | Außerhalb | Überweisung im Banking (siehe 4); Betrag kommt aus dem Festsetzungsbeschluss. |

## 6. Berichte, Statistik, Administration

| Punkt | Einstufung | Einschätzung |
|---|---|---|
| Anfangs-, Jahres-, Schlussbericht befüllen | Vorhanden / Bauen M | Vorlagen mit Kopfdaten vorhanden; Vorbefüllung mit Kontakten, Vorgängen, Zielen = Entwicklungsplan Punkt 6. |
| Statistik Betreuungsverein | Bauen S–M | Nur nötig, wenn Verein; Zahlen aus Listen/Export oder eigenem Dashlet. |
| Module der Betreuungsbehörde | Außerhalb | Anderer Anwenderkreis (Behörde), nicht Aufgabe dieser Akte. |
| Controlling (Fallbelastung, Umsätze, Fristeneinhaltung) | Bauen M / Extern | EspoCRM-Berichte sind Kaufmodul. Frei: eigene Dashlets (M) oder **Metabase** (Open Source) mit Lesezugriff auf die Datenbank (Extern). |
| Rechte, Rollen, Vertretung | Vorhanden / Bauen S | Rollen, Teams, Nur-lesen vorhanden; befristete Vertretung (Urlaub) als Komfort: Bauen S, sonst Teammitgliedschaft von Hand. |
| Mehrplatz, Mandantentrennung | Vorhanden / Außerhalb | Mehrplatz über Browser und eine Datenbank vorhanden; Bürogemeinschaft mit getrennten Mandanten: Teams reichen für Sichtbarkeit, harte Trennung = getrennte Installationen. Zugriff von außen nur über VPN/HTTPS (einrichten, nicht Teil der Erweiterung). |
| Datensicherung | Vorhanden | `tools/sicherung.sh` mit Prüfung, täglich. Externes Ziel offen. |
| Änderungsprotokoll (Audit) | Vorhanden / Einstellen | EspoCRM protokolliert geänderte Felder (bei Personen u. a. Status, Bestellung, Aufgabenkreise) und Zugriffe (Action History); weitere Felder auf „protokolliert“ stellen. |
| Löschkonzept mit Fristen | Bauen M | Aufbewahrungsende je Akte, Job, der abgelaufene Akten samt paperless-Dokumenten löscht (mit Freigabe). Fristen selbst (z. B. Rechnungsunterlagen) rechtlich klären. |

## 7. Ergebnis

**Schon da oder nur einstellen (rund die Hälfte):** Adressbuch, Aktenplan, Verlauf, Posteingang mit OCR und Stapeln,
Vorschau, Vorlagen, Aufgaben mit Erinnerungen, Kalender, Fristen für Berichte/Widerspruch/Vergütung, VBVG-Rechner
mit Antrag, Rechte und Teams, Sicherung, Änderungsprotokoll, E-Mail-Client.

**Sinnvoll selbst zu bauen (passt zum System):**
1. Stammdaten ergänzen (Status Ruhend/Archiviert, Aktennummer, Staatsangehörigkeit, Familienstand, Sterbedatum,
   Betreuungsart, Gesundheitsdaten, Biografie) – S–M.
2. Rollen an Verknüpfungen Person↔Institution/Kontakt – M.
3. Genehmigungen/Unterbringung/Einwilligungsvorbehalt mit Fristen – M (schon geplant).
4. Persönliche Kontakte mit Dauer und Tätigkeitsart – M (schon geplant; deckt Zeiterfassung mit ab).
5. Berichte vorbefüllen – M (schon geplant).
6. Vermögensverzeichnis, Kassenbuch, Rechnungslegungsvorlage – M.
7. ICS-Abo für Kalender, Serienbrief, Zahlungserinnerung Vergütung, Löschkonzept – je S–M.
8. Controlling-Dashlets – M (oder Metabase extern).

**Daneben mit freier Software (Extern):** Online-Banking und Zahlungsverkehr mit **Hibiscus** (Umsätze als CSV/CAMT
an die Rechnungslegung), Auswertungen mit **Metabase**, Office-Formate in paperless mit **Tika/Gotenberg**.

**Außerhalb lösen:** beBPo/EGVP (zugelassene Software), Fax, Scanner-Ansteuerung (Scan-to-Folder nutzen),
Zwei-Wege-Sync mit Exchange/Outlook, Zwei-Wege-Anbindung an Desktop-Word, Module der Betreuungsbehörde,
harte Mandantentrennung (eigene Installationen).
