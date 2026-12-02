# Berichtsfristen in PHP – Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Die automatischen Berichtsfristen (Vermögensverzeichnis, Anfangsbericht, Jahresbericht, Rechnungslegung, Überprüfung, Folgefristen) wandern aus den EspoCRM-Formeln in ein getestetes PHP-Modul – ohne doppelte Aufgaben und mit korrektem Monatsende.

**Architecture:** Ein tiefes Modul `Tools/Fristen/Berichtsfristen` mit drei Methoden, aufgerufen von zwei AfterSave-Hooks (Betreuter, Task). Zuordnung zu Vorgang und Person übernehmen weiter die bestehenden Task-Hooks `VorgangZuordnen`/`PersonSetzen` (die Naht, durch die jede Aufgabe läuft). Getestet wird über die Schnittstelle gegen die echte Datenbank in einer Transaktion, die am Ende zurückgerollt wird; paperless ist innerhalb der Transaktion abgeschaltet.

**Tech Stack:** PHP 8.2, EspoCRM 9 (Hooks, EntityManager), MariaDB, Testskripte im Stil von `tests/*.php` (`check()` + Exit-Code).

**Spec:** `docs/plan/entwicklungsplan.md`, Abschnitt Technik („Fristen-Regeln in PHP“) und Phase 2/3 (spätere Fristarten bauen auf diesem Modul auf).

## Global Constraints

- Fristen wie bisher: Vermögensverzeichnis Bestellung + 1 Monat, Anfangsbericht + 3 Monate, Jahresbericht + 12 Monate, Rechnungslegung + 12 Monate, Überprüfung 3 Monate vor „Überprüfung spätestens bis“, Folgefrist + 12 Monate ab Fälligkeit der erledigten Aufgabe.
- Monatsrechnung mit Monatsende-Kappung: 31.01. + 1 Monat = 28./29.02. (bisher lieferte `datetime\addMonths` den 03.03.).
- Aufgaben: Status `Not Started`, `assignedUserId` und `teamsIds` von der Person; Name „<Aufgabenart> – <Name der Person>“.
- Bestehende Personen mit `fristenAngelegt = true` bekommen keine neuen Aufgaben.
- Daten des Nutzers nicht verändern; Tests rollen alles zurück und berühren paperless nicht.
- Sprache in Code-Kommentaren, Meldungen und Commits: Deutsch.

## Review Focus

- Person zweimal kurz hintereinander gespeichert (z. B. Inline-Edit) → genau vier Erstfristen, nicht acht. Test in Task 3.
- „Überprüfung spätestens bis“ mehrfach geändert → genau eine offene Überprüfungsaufgabe mit neuem Datum (bisher entstand je Änderung eine weitere). Test in Task 3.
- „Überprüfung spätestens bis“ geleert → bestehende Aufgabe bleibt unverändert, keine neue. Test in Task 3.
- Jahresbericht erledigt, wieder geöffnet, erneut erledigt → genau eine Folgefrist. Test in Task 4.
- Folgefrist einer Aufgabe am Vorgang „Rechtliche Betreuung“ bleibt an diesem Vorgang. Test in Task 4.

---

### Task 1: Testgerüst gegen die Datenbank

**Files:**
- Create: `tests/lib/espo-test.php`
- Create: `tests/espo-test-test.php`

**Interfaces:**
- Produces: `EspoTest::start(): EspoTest` (bootstrap aus `ESPO_DIR`, Standard `~/Sites/espocrm`; System-Benutzer; `BEGIN`; Integration „Paperless“ innerhalb der Transaktion `enabled = false`), `$t->em(): EntityManager`, `$t->create(string $typ, string $klasse): object` (über `InjectableFactory`), `$t->person(array $werte = []): Entity` (Betreuter „Test Person“, Team/Benutzer des ersten Admins), `$t->ende(): void` (`ROLLBACK`), sowie `check(string $label, mixed $got, mixed $expected)` wie in den bestehenden Tests.

- [ ] **Step 1: Test schreiben** – `tests/espo-test-test.php`: `$t = EspoTest::start(); $p = $t->person(['lastName' => 'Rollback']); $id = $p->getId(); $t->ende();` danach mit neuer Verbindung `check('Rollback entfernt Person', $em->getEntityById('Betreuter', $id), null)` und `check('paperless nach Test wieder an', <Integration Paperless enabled>, <Wert vor dem Test>)`.
- [ ] **Step 2: Ausführen, schlägt fehl** – `php tests/espo-test-test.php` → Fehler „Class EspoTest not found“.
- [ ] **Step 3: `EspoTest` implementieren** – PDO-Transaktion über `$em->getPDO()`; `ende()` auch über `register_shutdown_function`, damit ein abgebrochener Test nichts hinterlässt.
- [ ] **Step 4: Ausführen, besteht** – `php tests/espo-test-test.php | tail -1` → „Alle Tests bestanden.“; danach `SELECT COUNT(*) FROM betreuter WHERE last_name='Rollback'` = 0.
- [ ] **Step 5: Commit** – `git add tests/lib tests/espo-test-test.php && git commit -m "Testgerüst: Tests gegen EspoCRM in zurückgerollter Transaktion"`

### Task 2: Monatsrechnung mit Kappung

**Files:**
- Modify: `src/files/custom/Espo/Modules/Betreuung/Tools/Fristen/FristRechner.php` (private `addMonthClamped` → öffentliche Methode)
- Test: `tests/fristrechner-test.php`

**Interfaces:**
- Produces: `FristRechner::plusMonate(string $datum, int $monate): string` (Y-m-d, negativ erlaubt, Tag auf Monatsende gekappt). `widerspruchsfrist()` nutzt sie intern; Ergebnisse dort unverändert.

- [ ] **Step 1: Tests ergänzen** – `plusMonate('2026-01-31', 1) === '2026-02-28'`, `plusMonate('2028-01-31', 1) === '2028-02-29'`, `plusMonate('2026-03-31', -1) === '2026-02-28'`, `plusMonate('2026-05-15', 12) === '2027-05-15'`, `plusMonate('2031-06-10', -3) === '2031-03-10'`.
- [ ] **Step 2: Ausführen, schlägt fehl** – `php tests/fristrechner-test.php` → „Call to undefined method“.
- [ ] **Step 3: `plusMonate` implementieren**, `addMonthClamped` darauf zurückführen.
- [ ] **Step 4: Ausführen, besteht** – alle bisherigen Widerspruchsfrist-Tests bleiben grün.
- [ ] **Step 5: Commit** – `git commit -am "FristRechner::plusMonate mit Monatsende-Kappung"`

### Task 3: Erstfristen und Überprüfung

**Files:**
- Create: `src/files/custom/Espo/Modules/Betreuung/Tools/Fristen/Berichtsfristen.php`
- Create: `src/files/custom/Espo/Modules/Betreuung/Hooks/Betreuter/Berichtsfristen.php` (AfterSave, `$order = 20`)
- Delete: `src/files/custom/Espo/Modules/Betreuung/Resources/metadata/formula/Betreuter.json`
- Test: `tests/berichtsfristen-test.php`

**Interfaces:**
- Consumes: `EspoTest` (Task 1), `FristRechner::plusMonate` (Task 2).
- Produces: `Berichtsfristen::ERSTFRISTEN = ['Vermögensverzeichnis' => 1, 'Anfangsbericht' => 3, 'Jahresbericht' => 12, 'Rechnungslegung' => 12]`, `Berichtsfristen::UEBERPRUEFUNG_VORLAUF = 3`, `fuerBestellung(Entity $person): int` (Anzahl angelegt; setzt `fristenAngelegt` per Update ohne Hooks), `fuerUeberpruefung(Entity $person): void` (eine offene Aufgabe „Überprüfung/Verlängerung“: vorhandene verschieben, sonst anlegen).

- [ ] **Step 1: Tests schreiben** – mit `$t->person(['bestellungsdatum' => '2026-01-31'])`:
  `check('vier Erstfristen', <offene Aufgaben je fristart der Person>, ['Anfangsbericht' => '2026-04-30', 'Jahresbericht' => '2027-01-31', 'Rechnungslegung' => '2027-01-31', 'Vermögensverzeichnis' => '2026-02-28'])`;
  erneut speichern (`description` ändern) → weiterhin 4;
  `ueberpruefungBis = '2031-06-10'` speichern, dann `'2031-09-30'` → genau 1 offene Überprüfungsaufgabe, fällig `'2031-06-30'`;
  `ueberpruefungBis = null` → weiterhin 1, Datum unverändert;
  Person mit `fristenAngelegt = true` und Bestellungsdatum anlegen → 0 Erstfristen.
- [ ] **Step 2: Ausführen, schlägt fehl** – mit der Formel noch aktiv: Überprüfung liefert 2 statt 1, Vermögensverzeichnis `2026-03-03` statt `2026-02-28`.
- [ ] **Step 3: Modul und Hook implementieren, Formel `Betreuter.json` löschen.** Hook ruft `fuerBestellung` nur bei gesetztem `bestellungsdatum` und `!fristenAngelegt`, `fuerUeberpruefung` nur bei `isAttributeChanged('ueberpruefungBis')` und gesetztem Wert.
- [ ] **Step 4: Bauen, installieren, ausführen, besteht** – `./build.sh`, Installation laut CLAUDE.md, `php tests/berichtsfristen-test.php | tail -1`.
- [ ] **Step 5: Commit** – `git commit -m "Berichtsfristen: Erstfristen und Überprüfung in PHP, ohne Doppel"`

### Task 4: Folgefristen

**Files:**
- Modify: `src/files/custom/Espo/Modules/Betreuung/Tools/Fristen/Berichtsfristen.php`
- Create: `src/files/custom/Espo/Modules/Betreuung/Hooks/Task/Folgefrist.php` (AfterSave)
- Delete: `src/files/custom/Espo/Modules/Betreuung/Resources/metadata/formula/Task.json`
- Test: `tests/berichtsfristen-test.php`

**Interfaces:**
- Produces: `Berichtsfristen::FOLGEFRISTEN = ['Jahresbericht', 'Rechnungslegung']`, `folgefrist(Entity $aufgabe): ?Entity` (legt an, wenn noch keine offene oder erledigte Aufgabe gleicher Art und gleichen Elternteils mit Fälligkeit `plusMonate(dateEndDate, 12)` existiert).

- [ ] **Step 1: Tests ergänzen** – Jahresbericht der Testperson auf `Completed` → genau eine neue Aufgabe fällig `'2028-01-31'`, gleicher `parentType`/`parentId`; wieder `Not Started`, dann `Completed` → weiterhin genau eine; Aufgabe „Antrag“ erledigen → keine Folgefrist.
- [ ] **Step 2: Ausführen, schlägt fehl** – zweite Erledigung erzeugt mit der Formel eine zweite Folgefrist.
- [ ] **Step 3: `folgefrist` und Hook implementieren, Formel `Task.json` löschen.**
- [ ] **Step 4: Bauen, installieren, alle Tests** – `for t in tests/*.php; do php $t | tail -1; done` → nur „Alle Tests bestanden.“
- [ ] **Step 5: Commit** – `git commit -m "Folgefristen in PHP, einmal je Zeitraum"`

### Task 5: Umstieg und Dokumentation

**Files:**
- Modify: `src/scripts/AfterInstall.php` (Formel-Dateien der Vorversion entfernen; Warnung ins Log, wenn `custom/Espo/Custom/Resources/metadata/formula/{Betreuter,Task}.json` den Marker `[betreuung-setup]` enthält)
- Modify: `README.md` (Abschnitt „Fristen-Automatik“: Zeiträume stehen in `Berichtsfristen.php`, nicht mehr in der Formel)
- Create: `docs/adr/0009-berichtsfristen-in-php-statt-formel.md`
- Modify: `docs/agent/espocrm.md`

- [ ] **Step 1: Prüfung vorbereiten** – nach Installation: `ls ~/Sites/espocrm/custom/Espo/Modules/Betreuung/Resources/metadata/formula/` → leer; `entityDefs`-Formel von Betreuter und Task über `php -r` leer.
- [ ] **Step 2: Installation, Prüfung ausführen** – Erwartet: keine Formel, Log ohne Warnung (es gibt keine eigene Formel).
- [ ] **Step 3: Gegenprobe an echten Daten** – Anzahl offener Aufgaben je Person vor und nach der Installation identisch (kein Nachlegen bei `fristenAngelegt = true`).
- [ ] **Step 4: ADR, README, espocrm.md schreiben** – ADR: Formel war ohne Tests, ohne Kappung und erzeugte Doppel; Preis: Zeiträume nur noch im Code änderbar.
- [ ] **Step 5: Commit, Version 1.9.0 nach CLAUDE.md** (Manifest, README-Paketname, neues `dist/`, Diff auf Zugangsdaten prüfen).
