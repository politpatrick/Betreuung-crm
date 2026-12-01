# paperless-ngx ist das Archiv, EspoCRM die Akte

Dateien liegen in paperless-ngx (OCR, Volltextsuche, Fassungen); EspoCRM hält das Dokument mit Person, Absender,
Empfänger, Vorgang und paperless-ID. Das Adressbuch ist zugleich die Korrespondenten-Liste von paperless (EspoCRM führt,
paperless lernt aus Zuordnungen); betreute Personen sind paperless-Tags, erkannt per Regex über Name und Aktenzeichen.
Gewählt, weil paperless Scan-Eingang, OCR und Archivierung besser kann als EspoCRM und der Betreuer es bereits nutzte.

## Consequences

- Gleichnamige Personen ohne Aktenzeichen bekommen getrennte Tags; heißt eine Person wie das Büro, erkennt paperless
  sie nur über das Aktenzeichen.
- paperless rät Korrespondenten oft falsch; der Posteingang erkennt den Absender deshalb selbst aus dem Briefkopf.
