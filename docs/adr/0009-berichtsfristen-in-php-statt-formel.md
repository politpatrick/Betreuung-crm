# Berichtsfristen in PHP statt EspoCRM-Formel

Die automatischen Berichtsfristen (Vermögensverzeichnis, Anfangs-/Jahresbericht, Rechnungslegung, Überprüfung,
Folgefristen) entstehen seit 1.9 in `Tools/Fristen/Berichtsfristen`, aufgerufen von AfterSave-Hooks an Person und
Aufgabe. Bis 1.8 standen sie als Formel (`beforeSaveCustomScript`) in den Metadaten.

Gründe: Die Formel war nicht testbar, rechnete Monatsenden falsch (31.01. + 1 Monat = 03.03.), legte bei jeder
Änderung von „Überprüfung spätestens bis“ eine weitere Aufgabe an und bei erneutem Erledigen eine zweite Folgefrist.
Die kommenden Fristen (Genehmigungen, Betreuungsende, Kontaktwarnung) brauchen dieselben Regeln; sie bauen auf dem
Modul auf und werden mit dem Testgerüst (`tests/lib/espo-test.php`) gegen die Datenbank getestet.

## Considered Options

- Formel behalten und korrigieren: bleibt ohne Tests; Monatsende-Kappung und Doppelprüfung sind in der Formelsprache umständlich.
- Workflows von EspoCRM: nur im kostenpflichtigen Zusatzpaket.

## Consequences

- Die Standardzeiträume ändert man im Code (Konstanten in `Berichtsfristen`), nicht mehr im Entity Manager. Einzelne
  Aufgaben bleiben frei umdatierbar.
- Eine eigene Formel mit dem alten Block `[betreuung-setup]` würde doppelt anlegen; die Installation meldet das im Log.
