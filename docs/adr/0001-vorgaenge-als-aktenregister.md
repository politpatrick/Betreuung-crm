# Vorgänge sind Themen der Akte, Arbeitsschritte sind Aufgaben

EspoCRMs „Case“ (Ticket) ist zum **Vorgang** umgedeutet: ein Thema der Akte einer betreuten Person (Aktenregister),
nicht ein abzuarbeitender Fall. Was zu erledigen ist (Antrag, Widerspruch, Klage, Genehmigung, Bericht), ist eine
**Aufgabe** mit Aufgabenart und Fälligkeit, die nach Möglichkeit an einem Vorgang hängt. Deshalb heißt „Case“ überall
„Vorgang“, der Status ist Offen/Ruhend/Abgeschlossen statt der Ticket-Status (alte Werte werden beim Speichern
umgesetzt), und die Vorgangsart enthält nur Themen. Gewählt, weil Betreuer ihre Akten nach Lebensbereichen führen und
ein Ticket-Modell Themen und Arbeitsschritte vermischt hätte.

## Consequences

- Jede Aufgabe trägt zusätzlich die betreute Person (aus Vorgang oder Person), damit Listen, Filter und Panels die
  Person zeigen, obwohl die Aufgabe am Vorgang hängt.
- Berichtspflichten und Vergütungsanträge wandern automatisch an den Vorgang „Rechtliche Betreuung“.
