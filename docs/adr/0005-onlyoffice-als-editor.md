# ONLYOFFICE Docs (Community Edition) als Editor und PDF-Wandler

Dokumente werden im eingebetteten ONLYOFFICE Document Server bearbeitet (JWT, Rückruf speichert jede Fassung nach
paperless); derselbe Dienst wandelt Office-Dateien beim Ablegen in PDF. Briefe aus Word-Vorlagen erzeugt die
Erweiterung selbst (DOCX-Merge in PHP, `Tools/Brief/BriefService`), unabhängig vom Editor (`OnlyofficeService`: Editor,
Speichern, PDF).

## Considered Options

- EdenText, SuperDoc, docx-editor, Casual Docs (geprüft 2026-12): schlanker, aber jung bzw. Beta, ohne serverseitige
  PDF-Wandlung und bei Word-Treue unbewiesen. SuperDoc wäre der Kandidat für einen späteren Probelauf.
- Collabora Online, Euro-Office: nicht schlanker als ONLYOFFICE.
