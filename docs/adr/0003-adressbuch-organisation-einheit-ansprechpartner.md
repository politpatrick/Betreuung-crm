# Adressbuch: Organisation, Einheit, Ansprechpartner, Privatperson

EspoCRMs Account ist die **Institution**: ohne „Gehört zu“ eine Organisation, mit „Gehört zu“ eine Organisationseinheit
(eine Ebene). Ein Contact mit Institution ist **Ansprechpartner**, ohne Institution **Privatperson**. An Person und
Vorgang stehen nur Organisationen und Privatpersonen (Post von Einheit oder Ansprechpartner verknüpft die Organisation);
Einheiten und Ansprechpartner zeigt nur die Maske der Institution. Als Absender und Empfänger bleiben alle wählbar.
Einheiten tragen ihre Organisation **im gespeicherten Namen** („Geschäftsstelle Musterstadt (Jobcenter Kreis
Musterland)“), damit sie überall gleich und eindeutig erscheinen; Briefanschrift und Texterkennung nutzen den reinen
Einheitsnamen.

## Considered Options

- Anzeigename nur im Browser zusammensetzen: verworfen, weil Listen, Auswahlfelder, Suche und paperless sonst
  verschiedene Namen zeigten.
