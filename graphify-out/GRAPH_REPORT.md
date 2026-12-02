# Graph Report - betreuung-crm  (2026-12-02)

## Corpus Check
- 292 files · ~62,433 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 3 file(s) not represented in the graph (top: (none) 3)

## Summary
- 1057 nodes · 2430 edges · 92 communities (43 shown, 49 thin omitted)
- Extraction: 94% EXTRACTED · 6% INFERRED · 0% AMBIGUOUS · INFERRED: 157 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Jobs und paperless-Client
- Posteingang-Dienst
- Vorlagen-Generatoren
- Aufgaben an Vorgängen
- Adressbuch und Gericht
- Vorgang Organisation und Person
- Suchfeld-Baustein
- paperless-Korrespondenten
- Frist- und Vergütungsrechner
- API-Endpunkte
- Briefe
- ONLYOFFICE-Dienst
- Gericht abgleichen
- paperless-Endpunkte
- Word-Platzhalter
- Bezüge-API
- Absender-Erkennung
- Auswahlwerte
- Eigene Objekte
- Anschrift
- Fristen der Person
- Abrechnungen aktualisieren
- JWT
- Dokumentdatum
- Vorgangsvorschlag-API
- Installation und Migration
- Zuordnen-API
- Betreute Person
- Hooks paperless und Namen
- Posteingang-Liste
- Vergütung berechnen
- Filter und Schnellsuche
- Posteingang-Maske
- Bezüge-Panel
- Brief-Dialog
- Panels anordnen Dialog
- Ansprechpartner-Panel
- Absender/Empfänger-Feld
- Neues Dokument
- Schriftstücke-Panel
- Fristen-Panel
- Auswahlfeld (enum)
- Abrechnungspositionen
- Betreuungsdaten-Panel
- Gehört zu
- Aufgaben-Panel
- Abrechnungen-Panel
- Anrede-Suchfeld
- Untere Spalte persönlich
- Seitenspalte persönlich
- Bauen und Prüfen
- paperless-Konfiguration
- ONLYOFFICE-Konfiguration
- Erweiterungs-Manifest
- Datenbank-Dienst
- Dienste-Installation
- Docker Compose
- Docker-Dienste
- Docker-Volumes
- EspoCRM-Installation
- EspoCRM-Fallstricke
- Vorgaben Suchfeld und Plus
- Arbeitsablauf und Dienste
- ADRs Vorgang und Gericht
- Vergütungsantrag PDF
- Glossar und Projektwissen
- Vertriebsobjekte aus
- Anordnung je Benutzer

## God Nodes (most connected - your core abstractions)
1. `Service` - 74 edges
2. `AbrechnungService` - 49 edges
3. `README Betreuung EspoCRM-Erweiterung` - 45 edges
4. `Organisation` - 31 edges
5. `GLOSSARY.md Fachbegriffe Betreuung` - 30 edges
6. `OnlyofficeService` - 29 edges
7. `Client` - 26 edges
8. `WebhookService` - 25 edges
9. `KorrespondentSync` - 23 edges
10. `TagSync` - 23 edges

## Surprising Connections (you probably didn't know these)
- `Panels anordnen je Benutzer und Maskenart` --semantically_similar_to--> `Panels anordnen (Benutzereinstellungen)`  [INFERRED] [semantically similar]
  docs/agent/oberflaeche.md → README.md
- `Browserpruefung im Headless-Chromium, keine Anmeldung` --semantically_similar_to--> `Testseiten ausserhalb EspoCRM, Headless-Chromium`  [INFERRED] [semantically similar]
  CLAUDE.md → docs/agent/espocrm.md
- `Anschriften der Institution (billingAddress/shippingAddress, anschriftFeld())` --semantically_similar_to--> `Postanschrift / Hausanschrift`  [INFERRED] [semantically similar]
  docs/agent/oberflaeche.md → GLOSSARY.md
- `Posteingang: Vorauswahl mit Stern-Markierung` --semantically_similar_to--> `Vorgangsvorschlag im Posteingang (3 Stufen)`  [INFERRED] [semantically similar]
  docs/agent/oberflaeche.md → README.md
- `CspFreigabe (clientCspScriptSourceList fuer ONLYOFFICE api.js)` --conceptually_related_to--> `ONLYOFFICE Docs Community Edition`  [INFERRED]
  docs/agent/espocrm.md → README.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Adressbuch-Modell Institution/Organisation/Einheit/Ansprechpartner/Privatperson** — glossary_institution, glossary_organisation, glossary_organisationseinheit, glossary_ansprechpartner, glossary_privatperson, docs_adr_0003_adressbuch_organisation_einheit_ansprechpartner_adressbuch_modell [EXTRACTED 1.00]
- **Dienste-Architektur EspoCRM + paperless-ngx + ONLYOFFICE** — claude_paperless_ngx, claude_onlyoffice, docs_adr_0004_paperless_als_archiv_paperless_als_archiv, docs_adr_0005_onlyoffice_als_editor_onlyoffice_als_editor, docs_adr_0006_dienste_in_docker_espocrm_nativ_dienste_docker_espocrm_nativ [EXTRACTED 1.00]
- **Posteingang-Zuordnungsablauf (Person, Absender, Datum, Vorgang, Frist)** — readme_posteingang_paperless, readme_absendererkennung, readme_dokumentdatum, readme_titelvorschlag, readme_vorgangsvorschlag, readme_widerspruchsfrist_webhook, docs_agent_oberflaeche_posteingang_vorauswahl [EXTRACTED 1.00]
- **Aktenmodell: Person, Vorgang, Aufgabe, Rechtliche Betreuung** — glossary_betreute_person, glossary_vorgang, glossary_aufgabe, glossary_rechtliche_betreuung_vorgang, glossary_berichtspflichten, docs_adr_0001_vorgaenge_als_aktenregister_vorgaenge_als_aktenregister, docs_adr_0002_betreuungsverfahren_als_vorgang_betreuungsverfahren_als_vorgang [INFERRED 0.85]
- **Vorrang custom/Espo/Custom und Migrationspflicht** — docs_agent_espocrm_custom_espo_custom_vorrang, docs_agent_espocrm_auswahlwerte, docs_agent_espocrm_ensureauswahlwerte, claude_afterinstall_php, readme_altskript_cbetreuter [INFERRED 0.85]
- **Auswahlfeld-als-Suchfeld-Muster** — docs_agent_oberflaeche_auswahlfeld_ist_suchfeld, docs_agent_oberflaeche_suchauswahl, docs_agent_oberflaeche_views_fields_enum, docs_agent_espocrm_fields_typ_view, docs_agent_espocrm_nativeselect_afterrender, docs_agent_oberflaeche_auswahl_zusatz [INFERRED 0.85]
- **Vergütungsantrag-PDF aus Abrechnung und Abrechnungsvorlage** — src_scripts_verguetungsantrag, src_scripts_verguetungsantrag_fuss, readme_rechnung_ustg [INFERRED 0.85]

## Communities (92 total, 49 thin omitted)

### Community 0 - "Jobs und paperless-Client"
Cohesion: 0.07
Nodes (9): PostPaperlessWebhook, PaperlessUrl, BetreuungPaperlessVorschau, FristenNachholen, FristRechner, WebhookService, Client, DokumentArchiv (+1 more)

### Community 1 - "Posteingang-Dienst"
Cohesion: 0.08
Nodes (3): GetVorgangSchriftstuecke, PostPaperlessOption, Service

### Community 10 - "Vorlagen-Generatoren"
Cohesion: 0.20
Nodes (16): Kommentare, daten_tabelle(), dokument(), feld(), gliederung(), herausgabe_tabelle(), kaestchen(), monats_tabellen() (+8 more)

### Community 12 - "Aufgaben an Vorgängen"
Cohesion: 0.13
Nodes (5): BetreuungsAufgaben, PersonSetzen, VorgangZuordnen, AufgabePerson, VorgangZuordnung

### Community 14 - "Adressbuch und Gericht"
Cohesion: 0.18
Nodes (3): EinheitName, Organisation, {closure#1}()

### Community 15 - "Vorgang Organisation und Person"
Cohesion: 0.17
Nodes (4): Organisation, PersonVerknuepfen, PersonVerknuepfen, PersonVerknuepfung

### Community 17 - "Suchfeld-Baustein"
Cohesion: 0.23
Nodes (3): Suchauswahl, destroy(), init()

### Community 18 - "paperless-Korrespondenten"
Cohesion: 0.20
Nodes (3): PaperlessKorrespondent, PaperlessKorrespondent, KorrespondentSync

### Community 2 - "API-Endpunkte"
Cohesion: 0.14
Nodes (11): GetBezuege, GetBriefOptionen, GetOnlyofficeEditor, GetPosteingangDokument, GetWiderspruchsfrist, PostAuswahlwert, PostBrief, PostDokumentAblegen (+3 more)

### Community 23 - "Gericht abgleichen"
Cohesion: 0.19
Nodes (3): GerichtAbgleichen, GerichtAbgleichen, Betreuungsgericht

### Community 28 - "paperless-Endpunkte"
Cohesion: 0.18
Nodes (3): GetBetreuterSchriftstuecke, GetPaperlessOptionen, PostPaperlessTagsAbgleichen

### Community 43 - "Eigene Objekte"
Cohesion: 0.43
Nodes (3): BetreuungAbrechnung, BetreuungAbrechnungsvorlage, BetreuungBriefvorlage

### Community 5 - "Abrechnungen aktualisieren"
Cohesion: 0.10
Nodes (6): AbrechnungenAktualisieren, AbrechnungenAktualisieren, AbrechnungenAktualisieren, AbrechnungenAktualisieren, RechtlicheBetreuung, EigeneNamen

### Community 6 - "Installation und Migration"
Cohesion: 0.10
Nodes (3): CspFreigabe, AfterInstall, AfterUninstall

### Community 7 - "Hooks paperless und Namen"
Cohesion: 0.14
Nodes (6): PaperlessTag, EigeneNamen, PaperlessFassung, OnlyofficeCsp, EigeneNamen, TagSync

### Community 8 - "Vergütung berechnen"
Cohesion: 0.14
Nodes (3): Berechnen, VerguetungFristen, AbrechnungService

### Community 9 - "Filter und Schnellsuche"
Cohesion: 0.12
Nodes (7): Einheiten, Organisationen, Abgeschlossen, Ruhend, TextFilter, Ansprechpartner, Privatpersonen

### Community 11 - "Posteingang-Maske"
Cohesion: 0.22
Nodes (25): afterRender(), applySuggestions(), assign(), auswahlHtml(), createAuswahl(), createOption(), handleError(), ladeAnsprechpartner() (+17 more)

### Community 31 - "Bezüge-Panel"
Cohesion: 0.29
Nodes (6): actionAlleUmschalten(), actionRefresh(), afterRender(), laden(), setup(), zeigen()

### Community 36 - "Brief-Dialog"
Cohesion: 0.39
Nodes (7): actionErstellen(), afterRender(), empfaengerAnlegen(), empfaengerHtml(), fehler(), ladeOptionen(), zeige()

### Community 38 - "Panels anordnen Dialog"
Cohesion: 0.39
Nodes (6): actionSpeichern(), actionZuruecksetzen(), afterRender(), aktion(), speichere(), zeige()

### Community 45 - "Ansprechpartner-Panel"
Cohesion: 0.48
Nodes (6): actionNeu(), actionRefresh(), afterRender(), laden(), setup(), zeige()

### Community 46 - "Absender/Empfänger-Feld"
Cohesion: 0.52
Nodes (6): actionClearLink(), afterRender(), art(), getMandatorySelectAttributeList(), neuAnlegen(), plusZeigen()

### Community 52 - "Schriftstücke-Panel"
Cohesion: 0.53
Nodes (5): actionRefresh(), afterRender(), load(), setup(), show()

### Community 56 - "Fristen-Panel"
Cohesion: 0.70
Nodes (4): actionRefresh(), afterRender(), load(), show()

### Community 57 - "Auswahlfeld (enum)"
Cohesion: 0.60
Nodes (3): afterRender(), istErweiterbar(), wertAnlegen()

### Community 60 - "Betreuungsdaten-Panel"
Cohesion: 0.83
Nodes (3): afterRender(), load(), setup()

### Community 20 - "Bauen und Prüfen"
Cohesion: 0.12
Nodes (11): build.sh script, src/scripts/AfterInstall.php (Migrationen, idempotent), Bauen und Installieren (build.sh, php command.php extension), graphify-out Wissensgraph, Serverseitige Pruefung mit bootstrap.php und tests/*.php, Testseiten ausserhalb EspoCRM, Headless-Chromium, Berichtspflichten, Fristen-Automatik (Bestellt am, Ueberpruefung, Folgefristen) (+3 more)

### Community 25 - "paperless-Konfiguration"
Cohesion: 0.12
Nodes (16): PAPERLESS_ADMIN_PASSWORD, PAPERLESS_ADMIN_USER, PAPERLESS_ALLOWED_HOSTS, PAPERLESS_CONSUMER_ENABLE_BARCODES, PAPERLESS_CONSUMER_POLLING_INTERVAL, PAPERLESS_CONSUMER_RECURSIVE, PAPERLESS_DBHOST, PAPERLESS_DBPASS (+8 more)

### Community 34 - "ONLYOFFICE-Konfiguration"
Cohesion: 0.20
Nodes (10): ALLOW_PRIVATE_IP_ADDRESS, JWT_ENABLED, JWT_SECRET, environment, extra_hosts, image, ports, restart (+2 more)

### Community 40 - "Erweiterungs-Manifest"
Cohesion: 0.25
Nodes (7): acceptableVersions, author, description, name, php, releaseDate, version

### Community 41 - "Datenbank-Dienst"
Cohesion: 0.25
Nodes (8): POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, environment, image, restart, volumes, paperless-db

### Community 42 - "Dienste-Installation"
Cohesion: 0.46
Nodes (6): dc(), die(), log(), install-dienste-macos.sh script, warn(), warte()

### Community 48 - "Docker Compose"
Cohesion: 0.29
Nodes (6): name, image, restart, volumes, services, paperless-redis

### Community 49 - "Docker-Dienste"
Cohesion: 0.29
Nodes (7): depends_on, extra_hosts, image, ports, restart, volumes, paperless

### Community 50 - "Docker-Volumes"
Cohesion: 0.29
Nodes (7): volumes, onlyoffice-data, onlyoffice-logs, paperless-data, paperless-db, paperless-media, paperless-redis

### Community 55 - "EspoCRM-Installation"
Cohesion: 0.60
Nodes (5): cron_einrichten(), die(), log(), install-espocrm-macos.sh script, warn()

### Community 13 - "EspoCRM-Fallstricke"
Cohesion: 0.12
Nodes (23): CspFreigabe (clientCspScriptSourceList fuer ONLYOFFICE api.js), ensureAuswahlwerte (Migration), Hook-Reihenfolge public static int $order, betreuung:views/fields/enum, Arrays in Metadaten ersetzen; __APPEND__ zum Anhaengen, Auswahlwerte schreibt nach custom/Espo/Custom, custom/Espo/Custom schlaegt Modul, Standardansicht je Feldtyp metadata/fields/<typ>.json (+15 more)

### Community 16 - "Vorgaben Suchfeld und Plus"
Cohesion: 0.12
Nodes (10): betreuung:views/record/detail-*-persoenlich, Plus-Knopf an Verknuepfungen, Vorbelegung getCreateAttributes(), betreuung:auswahl-zusatz, betreuung:anlegen / betreuung:link-erweiterung, betreuung:suchauswahl (Suche.init/focus/setValue), bottomPanelsDetail schaltet Panels ein (activities/history disabled), Dashboard zwei Spalten, Maske Institution (keine Reiter) (+2 more)

### Community 27 - "Arbeitsablauf und Dienste"
Cohesion: 0.18
Nodes (11): tools/dienste/compose.yaml und install-dienste-macos.sh, Betreuung EspoCRM-Erweiterung, Committen nur auf Zuruf (Version, dist-Paket, Zugangsdaten-Pruefung), dienste.env Zugangsdaten, EspoCRM 9 (nativ, localhost:8090), ONLYOFFICE (Docker), paperless-ngx (Docker), DOCX-Merge in PHP (Briefe aus Word-Vorlagen) (+3 more)

### Community 3 - "ADRs Vorgang und Gericht"
Cohesion: 0.12
Nodes (34): EspoCRM Case (Ticket) → Vorgang, Feld Betreuungsgericht an der Person (beidseitig abgeglichen), EspoCRM Account/Contact → Institution/Kontakt, Adressbuch als paperless-Korrespondenten, Betreute Personen als paperless-Tags (Regex Name/Aktenzeichen), Anschriften der Institution (billingAddress/shippingAddress, anschriftFeld()), Abrechnung, Abrechnungsvorlage (+26 more)

### Community 35 - "Vergütungsantrag PDF"
Cohesion: 0.31
Nodes (9): PDF-Vorlage Vergütungsantrag (Text), Rechnung und Antrag Vergütung §§ 7-9, 14 VBVG (Zweig Beruf), Briefkopf (Absender, Gerichtsanschrift, Rechnungsnummer/ENTWURF), Antrag Aufwandspauschale (Zweig art = Ehrenamt), PDF-Vorlage Vergütungsantrag (Fußzeile), Positionen-Tabelle (Monat, Aufenthalt, Vermögen, Pauschale), Summen (Rechnungsbetrag, Staatskasse § 1880 BGB, betreute Person), Rechnung nach § 14 Abs. 4 UStG, fortlaufende Rechnungsnummer (+1 more)

### Community 4 - "Glossar und Projektwissen"
Cohesion: 0.10
Nodes (36): tools/demodaten.php Beispieldaten (Musterstadt), Tests (fristrechner, dokumentdatum, verguetung, docxmerge), Tools/Fristen (Fristrechner, Webhook), Tools/Onlyoffice (Editor, Platzhalter, JWT), Tools/Paperless (API-Client, Personen-Tags), Tools/Verguetung (Verguetungsrechner VBVG, Abrechnungen), PrimaryFilters, selectDefs, textFilterClassName, Maske Person (Institutionen, Kontaktpersonen, Offene Aufgaben) (+28 more)

## Knowledge Gaps
- **20 isolated node(s):** `Arrays in Metadaten ersetzen; __APPEND__ zum Anhaengen`, `Modul-Layouts nur mit metadata/app/layouts.json`, `Logo und Favicon in Themes/Config`, `Bottom-Panels: this.options.panelName`, `Objekt abschalten per scopes disabled` (+15 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 218 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **49 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `README Betreuung EspoCRM-Erweiterung` connect `Glossar und Projektwissen` to `ADRs Vorgang und Gericht`, `Vergütungsantrag PDF`, `EspoCRM-Fallstricke`, `Vorgaben Suchfeld und Plus`, `Bauen und Prüfen`, `Arbeitsablauf und Dienste`, `Posteingang-Hilfsfunktionen`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **What connects `Arrays in Metadaten ersetzen; __APPEND__ zum Anhaengen`, `Modul-Layouts nur mit metadata/app/layouts.json`, `Logo und Favicon in Themes/Config` to the rest of the system?**
  _20 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Jobs und paperless-Client` be split into smaller, more focused modules?**
  _Cohesion score 0.0672316384180791 - nodes in this community are weakly interconnected._
- **Why does `Service` connect `Posteingang-Dienst` to `Jobs und paperless-Client`, `API-Endpunkte`, `Auswahlwerte`, `Abrechnungen aktualisieren`, `Posteingang-Liste`, `Adressbuch und Gericht`, `Briefe`, `Posteingang-Hilfsfunktionen`, `paperless-Vorschau und Archiv`, `Vorgangsvorschlag-API`, `paperless-Endpunkte`, `Zuordnen-API`?**
  _High betweenness centrality (0.060) - this node is a cross-community bridge._
- **Should `Posteingang-Dienst` be split into smaller, more focused modules?**
  _Cohesion score 0.08326530612244898 - nodes in this community are weakly interconnected._
- **Why does `Posteingang mit paperless-ngx` connect `Glossar und Projektwissen` to `Vorgaben Suchfeld und Plus`, `ADRs Vorgang und Gericht`, `Arbeitsablauf und Dienste`, `Posteingang-Hilfsfunktionen`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `Aufgaben an Vorgängen` be split into smaller, more focused modules?**
  _Cohesion score 0.12923076923076923 - nodes in this community are weakly interconnected._