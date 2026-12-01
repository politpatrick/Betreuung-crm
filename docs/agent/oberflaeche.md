# Oberfläche: Vorgaben und Erwartungen des Nutzers

Gesammelt aus der Zusammenarbeit; beim Bauen neuer Masken gilt alles hier. Neue Vorgaben des Nutzers hier ergänzen.

## Grundsätze

- **Zusammenhang statt Suchen**: Was zu einer betreuten Person, einem Vorgang, einer Institution oder einem Kontakt
  gehört, erscheint dort automatisch – Verknüpfungen entstehen aus Dokumenten, Vorgängen und Aufgaben, nicht von Hand.
- **Nichts doppelt, keine Reste**: kein Panel zweimal (Haupt- und Seitenspalte), keine Vertriebsbegriffe (Firma, Support,
  Verkaufschance, Fall), keine leeren Panels ohne Sinn.
- **Bezeichnungen aus dem Glossar**, überall gleich (Vorgang, Aufgabe, Aufgabenart, Institution, Ansprechpartner …).
- **Gleiche Namen unterscheidbar**: grauer Zusatz in Auswahlfeldern (Vorgang → Person, Person → Aktenzeichen/Geburtsdatum,
  Kontakt → Institution/Ort, Institution → Ort; `betreuung:auswahl-zusatz`, global über `fields.link*.view`).

## Felder

- **Jedes Auswahlfeld ist ein Suchfeld**: sichtbares Textfeld, Treffer darunter, jedes Wort zählt, Umlaute egal, Pfeile
  und Enter, Escape verwirft. Eigene Masken nutzen `betreuung:suchauswahl` (`Suche.init/focus/setValue`), keine
  `<select>` ohne das. Mehrwortsuche auch serverseitig (Vorgänge: Wort für Wort über Name, Beschreibung, Nummer, Person).
- **Vorschläge vorausfüllen**, nie still überschreiben: Was der Nutzer von Hand geändert hat, bleibt.
- Erweiterbare Auswahllisten (Vorgangsart, Aufgabenart) mit **+** direkt in der Maske.

## Panels und Masken

- **Beide Spalten nutzbar**, Anordnung je Benutzer und Maskenart über „Panels anordnen“ (Person, Vorgang, Institution,
  Kontakt); neue Panels müssen darin auftauchen.
- **Person**: Institutionen = Organisationen, Kontaktpersonen = Privatpersonen; „Offene Aufgaben“ (eigene und die ihrer
  Vorgänge, nach Fälligkeit, Überfälliges rot); Aufgaben-Panel ebenso nach Fälligkeit.
- **Institution**: Ansprechpartner, Organisationseinheiten, Betreute Personen, Vorgänge, Aufgaben, Dokumente – eine
  Organisation zählt mit Einheiten und Ansprechpartnern. Keine Reiter.
- **Kontakt**: Betreute Personen, Vorgänge, Aufgaben, Dokumente.
- **Anschriften der Institution**: Postanschrift (Feld `billingAddress`, maßgeblich für Briefe, sonst Hausanschrift) und
  Hausanschrift (`shippingAddress`). Neue Einheit über „Gehört zu“: beide Anschriften der Organisation als Vorschlag, nur
  in noch leere Anschriften. Für Briefe immer `Organisation::anschriftFeld()` nutzen.
- **Dokument**: „In ONLYOFFICE bearbeiten“, „In paperless ablegen“, „In paperless öffnen“ als eigene Knöpfe neben
  „Bearbeiten“. „Neues Dokument“ (leer oder aus Vorlage) an Person, Vorgang und in der Dokumentliste.
- **Dashboard**: zwei Spalten (Aufgaben, Kalender | offene Vorgänge, E-Mails).
- Listen zeigen standardmäßig Organisationen bzw. Privatpersonen; Einheiten und Ansprechpartner über Filter.

## Posteingang

- Person, Absender (aus dem Briefkopf, zuerst unter Institutionen/Kontakten der Person), Dokumenttyp, Dokumentdatum (aus
  dem Text) und **Vorgang werden vorausgewählt**; ★ markiert Vorschläge.
- Neuer Vorgang heißt „Absender – Freitext“; der Titelvorschlag übernimmt den Freitext.
- Nur Vorgänge der gewählten Person (offene zuerst, abgeschlossene wählbar); Aufgabe mit Aufgabenart optional.

## Erwartungen an Antworten

- Deutsch, knapp; bei Fragen zum Modell Abwägung und klare Empfehlung.
- Ehrlich trennen, was geprüft ist und was nur im Browser sichtbar wäre.
