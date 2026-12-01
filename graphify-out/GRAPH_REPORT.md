# Graph Report - betreuung-crm  (2026-12-01)

## Corpus Check
- 272 files · ~56,921 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 3 file(s) not represented in the graph (top: (none) 3)

## Summary
- 963 nodes · 2251 edges · 76 communities (42 shown, 34 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 167 edges (avg confidence: 0.87)
- Token cost: 215,462 input · 0 output

## Community Hubs (Navigation)
- API-Aktionen (Routen)
- Fehlerbehandlung & Dienste
- ONLYOFFICE-Editor & Einstiegspunkte
- README: Funktionen & Vergütung
- Vorgangsvorschlag & paperless-Vorschau
- paperless-Abgleich-Hooks
- Installation & CSP
- Fristen- & Vergütungsrechner
- Abrechnung & Entitäten-Hooks
- Filter & Schnellsuche
- Adressbuch-Logik & Gericht
- Posteingang-Maske
- Aufgaben-Zuordnung
- paperless-Client
- Fristen-Webhook & Jobs
- ADR Vorgänge & Gericht
- Vorgang ↔ Person verknüpfen
- EspoCRM-Fallstricke & ADR 0003/0007
- Abrechnungs-Aktualisierung
- Suchfeld (suchauswahl)
- Gerichtsabgleich
- paperless-Konfiguration
- paperless-URL & Schriftstücke
- Dienste & Editorwahl (ADR 0005/0006)
- Bezüge-Dienst
- Arbeitsablauf (CLAUDE.md)
- Oberflächen-Vorgaben
- Bezüge-Panel
- ONLYOFFICE-Konfiguration
- paperless-Archiv (ADR 0004)
- Absendererkennung
- Adressbuch-Modell (ADR 0003)
- Panels-anordnen-Dialog
- Manifest
- Postgres-Konfiguration
- Dienste-Installationsskript
- Controller
- Ansprechpartner-Panel
- Neues-Dokument-Dialog
- Offene-Aufgaben-Dienst
- Compose-Grundgerüst
- Compose-Dienstoptionen
- Docker-Volumes
- Neues-Dokument-Handler
- Schriftstücke-Panel
- Dokumentdatum-Erkennung
- EspoCRM-Installationsskript
- Offene-Aufgaben-Panel
- Abrechnungspositionen
- Betreuungsdaten-Panel
- Betreuter-Controller
- Aufgaben-Panel
- Abrechnungen-Panel
- Feldansicht link
- Feldansicht link-multiple
- Feldansicht link-parent
- Build-Skript
- Persönliche Hauptspalte
- Persönliche Seitenspalte
- README: Panels anordnen

## God Nodes (most connected - your core abstractions)
1. `Service` - 79 edges
2. `AbrechnungService` - 49 edges
3. `OnlyofficeService` - 44 edges
4. `Glossar Betreuung` - 30 edges
5. `WebhookService` - 29 edges
6. `Client` - 29 edges
7. `KorrespondentSync` - 28 edges
8. `TagSync` - 26 edges
9. `Organisation` - 25 edges
10. `VerguetungsRechner` - 22 edges

## Surprising Connections (you probably didn't know these)
- `PDF-Vorlage Vergütungsantrag (Text)` --semantically_similar_to--> `Briefvorlagen mit {{Platzhaltern}} (DIN 5008)`  [INFERRED] [semantically similar]
  src/scripts/verguetungsantrag.html → README.md
- `Bezeichnungen aus dem Glossar` --references--> `Glossar Betreuung`  [INFERRED]
  docs/agent/oberflaeche.md → GLOSSARY.md
- `Positionen-Tabelle (Monat, Aufenthalt, Vermögen, Pauschale)` --shares_data_with--> `Vergütungsabrechnung (Quartal, Abrechnungsmonate)`  [INFERRED]
  src/scripts/verguetungsantrag.html → README.md
- `Summen (Rechnungsbetrag, Staatskasse § 1880 BGB, betreute Person)` --shares_data_with--> `Vergütungsabrechnung (Quartal, Abrechnungsmonate)`  [INFERRED]
  src/scripts/verguetungsantrag.html → README.md
- `EspoCRM Case (Ticket) → Vorgang` --conceptually_related_to--> `EspoCRM 9 (nativ)`  [INFERRED]
  docs/adr/0001-vorgaenge-als-aktenregister.md → CLAUDE.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Vergütungsantrag-PDF aus Abrechnung und Abrechnungsvorlage** — src_scripts_verguetungsantrag, src_scripts_verguetungsantrag_fuss, readme_abrechnungsvorlage, readme_verguetungsabrechnung, readme_rechnung_ustg [INFERRED 0.85]
- **Widerspruchsfrist-Pipeline paperless → EspoCRM** — readme_paperless_ngx, readme_widerspruchsfrist_webhook, readme_widerspruchsfristen_nachholen, readme_fristberechnung_sgg, readme_aufgabe, readme_posteingang [EXTRACTED 1.00]
- **Aktenmodell: Person, Vorgang, Aufgabe, Dokument** — readme_betreuter, readme_vorgang, readme_aufgabe, readme_dokument [EXTRACTED 1.00]
- **Dienste-Architektur EspoCRM + paperless-ngx + ONLYOFFICE** — claude_espocrm, claude_paperless_ngx, claude_onlyoffice, docs_adr_0004_paperless_als_archiv_paperless_als_archiv, docs_adr_0005_onlyoffice_als_editor_onlyoffice_als_editor, docs_adr_0006_dienste_in_docker_espocrm_nativ_dienste_docker_espocrm_nativ [EXTRACTED 1.00]
- **Aktenmodell: Person, Vorgang, Aufgabe, Rechtliche Betreuung** — glossary_betreute_person, glossary_vorgang, glossary_aufgabe, glossary_rechtliche_betreuung_vorgang, glossary_berichtspflichten, docs_adr_0001_vorgaenge_als_aktenregister_vorgaenge_als_aktenregister, docs_adr_0002_betreuungsverfahren_als_vorgang_betreuungsverfahren_als_vorgang [INFERRED 0.85]
- **Adressbuch-Modell Institution/Organisation/Einheit/Ansprechpartner/Privatperson** — glossary_institution, glossary_organisation, glossary_organisationseinheit, glossary_ansprechpartner, glossary_privatperson, docs_adr_0003_adressbuch_organisation_einheit_ansprechpartner_adressbuch_modell [EXTRACTED 1.00]

## Communities (76 total, 34 thin omitted)

### Community 0 - "API-Aktionen (Routen)"
Cohesion: 0.09
Nodes (12): GetBetreuterSchriftstuecke, GetBriefOptionen, GetPaperlessOptionen, GetPosteingang, GetPosteingangDokument, GetVorgangSchriftstuecke, PostAuswahlwert, PostBrief (+4 more)

### Community 1 - "Fehlerbehandlung & Dienste"
Cohesion: 0.05
Nodes (3): EigeneNamen, {closure#1}(), {closure#3}()

### Community 2 - "ONLYOFFICE-Editor & Einstiegspunkte"
Cohesion: 0.08
Nodes (6): GetOnlyofficeEditor, PostOnlyofficeRueckmeldung, BetreuungOnlyofficeDatei, DocxMerge, Jwt, OnlyofficeService

### Community 3 - "README: Funktionen & Vergütung"
Cohesion: 0.07
Nodes (44): README: Betreuung EspoCRM-Erweiterung, Abrechnungsvorlage (Stufe 1/2, Verein, Ehrenamt), AfterInstall.php (Rollen, Team, Navigation, idempotent), Lizenz AGPL-3.0-or-later, Aufgabe (Aufgabenart, Frist = Fälligkeit), Betreute Person (Entität Betreuter), Betreuungsgericht (Feld an Person, Institution des Vorgangs), § 1878 BGB Aufwandspauschale Ehrenamt (+36 more)

### Community 4 - "Vorgangsvorschlag & paperless-Vorschau"
Cohesion: 0.10
Nodes (4): GetVorgangVorschlag, PostPaperlessOption, BetreuungPaperlessVorschau, Service

### Community 5 - "paperless-Abgleich-Hooks"
Cohesion: 0.13
Nodes (7): PaperlessKorrespondent, PaperlessTag, EigeneNamen, PaperlessKorrespondent, PaperlessFassung, EigeneNamen, TagSync

### Community 6 - "Installation & CSP"
Cohesion: 0.10
Nodes (4): OnlyofficeCsp, CspFreigabe, AfterInstall, AfterUninstall

### Community 7 - "Fristen- & Vergütungsrechner"
Cohesion: 0.12
Nodes (3): GetWiderspruchsfrist, FristRechner, VerguetungsRechner

### Community 8 - "Abrechnung & Entitäten-Hooks"
Cohesion: 0.15
Nodes (4): Berechnen, VerguetungFristen, {closure#1}(), AbrechnungService

### Community 9 - "Filter & Schnellsuche"
Cohesion: 0.12
Nodes (7): Einheiten, Organisationen, Abgeschlossen, Ruhend, TextFilter, Ansprechpartner, Privatpersonen

### Community 10 - "Adressbuch-Logik & Gericht"
Cohesion: 0.12
Nodes (5): EinheitName, AbrechnungenAktualisieren, AbrechnungenAktualisieren, AbrechnungenAktualisieren, Organisation

### Community 11 - "Posteingang-Maske"
Cohesion: 0.22
Nodes (25): afterRender(), applySuggestions(), assign(), auswahlHtml(), createAuswahl(), createOption(), handleError(), ladeAnsprechpartner() (+17 more)

### Community 12 - "Aufgaben-Zuordnung"
Cohesion: 0.13
Nodes (5): BetreuungsAufgaben, PersonSetzen, VorgangZuordnen, AufgabePerson, VorgangZuordnung

### Community 13 - "paperless-Client"
Cohesion: 0.19
Nodes (3): Client, DokumentArchiv, KorrespondentSync

### Community 14 - "Fristen-Webhook & Jobs"
Cohesion: 0.16
Nodes (5): PostFristenWebhookEinrichten, PostPaperlessWebhook, FristenNachholen, WebhookService, VorgangVorschlag

### Community 15 - "ADR Vorgänge & Gericht"
Cohesion: 0.20
Nodes (19): EspoCRM Case (Ticket) → Vorgang, Feld Betreuungsgericht an der Person (beidseitig abgeglichen), Abrechnung, Abrechnungsvorlage, Absender / Empfänger, Aufgabe, Aufgabenart, Ausschlussfrist (+11 more)

### Community 16 - "Vorgang ↔ Person verknüpfen"
Cohesion: 0.17
Nodes (4): Organisation, PersonVerknuepfen, PersonVerknuepfen, PersonVerknuepfung

### Community 17 - "EspoCRM-Fallstricke & ADR 0003/0007"
Cohesion: 0.12
Nodes (15): AfterInstall.php (Installation/Migration), EspoCRM 9 (nativ), scopes.<Objekt>.disabled, afterSave getFetched liefert alte Werte, __APPEND__ in Modul-Metadaten, bottomPanelsDetail-Layout, custom/Espo/Custom schlägt Modul, ensureAuswahlwerte (Migration) (+7 more)

### Community 19 - "Suchfeld (suchauswahl)"
Cohesion: 0.25
Nodes (3): destroy(), init(), Suchauswahl

### Community 20 - "Gerichtsabgleich"
Cohesion: 0.21
Nodes (3): GerichtAbgleichen, GerichtAbgleichen, Betreuungsgericht

### Community 21 - "paperless-Konfiguration"
Cohesion: 0.12
Nodes (16): PAPERLESS_ADMIN_PASSWORD, PAPERLESS_ADMIN_USER, PAPERLESS_ALLOWED_HOSTS, PAPERLESS_CONSUMER_ENABLE_BARCODES, PAPERLESS_CONSUMER_POLLING_INTERVAL, PAPERLESS_CONSUMER_RECURSIVE, PAPERLESS_DBHOST, PAPERLESS_DBPASS (+8 more)

### Community 24 - "Dienste & Editorwahl (ADR 0005/0006)"
Cohesion: 0.23
Nodes (9): dienste.env (Zugangsdaten), ONLYOFFICE, paperless-ngx, SuperDoc (Kandidat für späteren Probelauf), host.docker.internal / ALLOW_PRIVATE_IP_ADDRESS, CspFreigabe (clientCspScriptSourceList), ONLYOFFICE-Rückruf über host.docker.internal mit JWT, paperless-ngx 3.x API-Eigenheiten (+1 more)

### Community 26 - "Arbeitsablauf (CLAUDE.md)"
Cohesion: 0.20
Nodes (7): Betreuung – EspoCRM-Erweiterung, build.sh / dist-Paket, tools/demodaten.php (Beispieldaten Musterstadt), src/manifest.json (Version), src/ (Server-, Browser-, Installationscode), tests/*.php Server-Prüfungen, Wissensgraph graphify-out

### Community 27 - "Oberflächen-Vorgaben"
Cohesion: 0.20
Nodes (3): Preferences.betreuungPanels, betreuung:views/record/detail-*-persoenlich, Oberfläche: Vorgaben und Erwartungen des Nutzers

### Community 28 - "Bezüge-Panel"
Cohesion: 0.29
Nodes (6): actionAlleUmschalten(), actionRefresh(), afterRender(), laden(), setup(), zeigen()

### Community 29 - "ONLYOFFICE-Konfiguration"
Cohesion: 0.20
Nodes (10): ALLOW_PRIVATE_IP_ADDRESS, JWT_ENABLED, JWT_SECRET, environment, extra_hosts, image, ports, restart (+2 more)

### Community 30 - "paperless-Archiv (ADR 0004)"
Cohesion: 0.31
Nodes (8): Adressbuch als paperless-Korrespondenten, Betreute Personen als paperless-Tags (Regex Name/Aktenzeichen), DOCX-Merge in PHP (Briefe aus Word-Vorlagen), Aktenzeichen, Betreute Person, Briefvorlage, Dokument, Posteingang

### Community 32 - "Adressbuch-Modell (ADR 0003)"
Cohesion: 0.54
Nodes (7): EspoCRM Account/Contact → Institution/Kontakt, Adressbuch, Ansprechpartner, Institution, Organisation, Organisationseinheit, Privatperson

### Community 33 - "Panels-anordnen-Dialog"
Cohesion: 0.39
Nodes (6): actionSpeichern(), actionZuruecksetzen(), afterRender(), aktion(), speichere(), zeige()

### Community 34 - "Manifest"
Cohesion: 0.25
Nodes (7): acceptableVersions, author, description, name, php, releaseDate, version

### Community 35 - "Postgres-Konfiguration"
Cohesion: 0.25
Nodes (8): POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, environment, image, restart, volumes, paperless-db

### Community 36 - "Dienste-Installationsskript"
Cohesion: 0.46
Nodes (6): dc(), die(), log(), install-dienste-macos.sh script, warn(), warte()

### Community 37 - "Controller"
Cohesion: 0.43
Nodes (3): BetreuungAbrechnung, BetreuungAbrechnungsvorlage, BetreuungBriefvorlage

### Community 38 - "Ansprechpartner-Panel"
Cohesion: 0.48
Nodes (6): actionNeu(), actionRefresh(), afterRender(), laden(), setup(), zeige()

### Community 39 - "Neues-Dokument-Dialog"
Cohesion: 0.48
Nodes (5): actionErstellen(), afterRender(), fehler(), ladeOptionen(), zeige()

### Community 41 - "Compose-Grundgerüst"
Cohesion: 0.29
Nodes (6): name, image, restart, volumes, services, paperless-redis

### Community 42 - "Compose-Dienstoptionen"
Cohesion: 0.29
Nodes (7): depends_on, extra_hosts, image, ports, restart, volumes, paperless

### Community 43 - "Docker-Volumes"
Cohesion: 0.29
Nodes (7): volumes, onlyoffice-data, onlyoffice-logs, paperless-data, paperless-db, paperless-media, paperless-redis

### Community 46 - "Schriftstücke-Panel"
Cohesion: 0.53
Nodes (5): actionRefresh(), afterRender(), load(), setup(), show()

### Community 48 - "EspoCRM-Installationsskript"
Cohesion: 0.60
Nodes (5): cron_einrichten(), die(), log(), install-espocrm-macos.sh script, warn()

### Community 49 - "Offene-Aufgaben-Panel"
Cohesion: 0.70
Nodes (4): actionRefresh(), afterRender(), load(), show()

### Community 51 - "Betreuungsdaten-Panel"
Cohesion: 0.83
Nodes (3): afterRender(), load(), setup()

## Knowledge Gaps
- **21 isolated node(s):** `EspoCRM (9.3.11 / 10.1.4)`, `Organisationseinheit (Institution mit Gehört zu)`, `Panels anordnen (pro Benutzer)`, `Massenscans und Trennblatt PATCHT`, `build.sh / dist-Paket` (+16 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 200 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **34 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Service` connect `Vorgangsvorschlag & paperless-Vorschau` to `API-Aktionen (Routen)`, `Fehlerbehandlung & Dienste`, `paperless-Abgleich-Hooks`, `Fristen- & Vergütungsrechner`, `Adressbuch-Logik & Gericht`, `paperless-Client`, `Fristen-Webhook & Jobs`, `Dokumentdatum-Erkennung`, `paperless-URL & Schriftstücke`, `Absendererkennung`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **What connects `EspoCRM (9.3.11 / 10.1.4)`, `Organisationseinheit (Institution mit Gehört zu)`, `Panels anordnen (pro Benutzer)` to the rest of the system?**
  _21 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `API-Aktionen (Routen)` be split into smaller, more focused modules?**
  _Cohesion score 0.08862745098039215 - nodes in this community are weakly interconnected._
- **Why does `OnlyofficeService` connect `ONLYOFFICE-Editor & Einstiegspunkte` to `API-Aktionen (Routen)`, `Fehlerbehandlung & Dienste`, `Vorgangsvorschlag & paperless-Vorschau`, `paperless-Abgleich-Hooks`, `Installation & CSP`, `Adressbuch-Logik & Gericht`, `paperless-Client`, `Fristen-Webhook & Jobs`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `Fehlerbehandlung & Dienste` be split into smaller, more focused modules?**
  _Cohesion score 0.05357142857142857 - nodes in this community are weakly interconnected._
- **Why does `AbrechnungService` connect `Abrechnung & Entitäten-Hooks` to `API-Aktionen (Routen)`, `Fehlerbehandlung & Dienste`, `Vorgangsvorschlag & paperless-Vorschau`, `Fristen- & Vergütungsrechner`, `Adressbuch-Logik & Gericht`, `Aufgaben-Zuordnung`, `Abrechnungs-Aktualisierung`, `Gerichtsabgleich`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `ONLYOFFICE-Editor & Einstiegspunkte` be split into smaller, more focused modules?**
  _Cohesion score 0.08156028368794327 - nodes in this community are weakly interconnected._