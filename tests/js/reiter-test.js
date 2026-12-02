// Tests: Reiter der Panels (panel-anordnung.js) mit nachgebildeter Ansicht. Aufruf: node tests/js/reiter-test.js
// SPDX-License-Identifier: AGPL-3.0-or-later
const fs = require('fs');
let modul;
global.define = (n, d, f) => { modul = f(); };
global.sessionStorage = {d: {}, getItem(k) { return this.d[k] ?? null; }, setItem(k, v) { this.d[k] = v; }};
const basis = __dirname + '/../../src/files';
eval(fs.readFileSync(basis + '/client/custom/modules/betreuung/src/panel-anordnung.js', 'utf8'));
const defs = JSON.parse(fs.readFileSync(basis + '/custom/Espo/Modules/Betreuung/Resources/metadata/clientDefs/Betreuter.json', 'utf8')).betreuungReiter;
const view = (prefs, namen) => ({
    scope: 'Betreuter', model: {defs: {links: {}}},
    panelList: namen.map(n => ({name: n, label: n})),
    getMetadata: () => ({get: k => (Array.isArray(k) && k[2] === 'betreuungReiter') ? defs : null}),
    getPreferences: () => ({get: () => prefs}),
    translate: x => x, recordHelper: {setPanelStateParam() {}},
});
let fehler = 0;
const check = (l, a, b) => { const ok = JSON.stringify(a) === JSON.stringify(b); fehler += !ok; console.log((ok ? '✓ ' : '✗ ') + l + ' ' + JSON.stringify(a) + (ok ? '' : ' erwartet ' + JSON.stringify(b))); };

// Standard: Reiter in Reihenfolge, Panels zugeordnet, unbekanntes in „Weitere“
let v = view({}, ['schriftstuecke', 'fristen', 'zahlungen', 'genehmigungen', 'institutionen', 'vorgaenge', 'meetings']);
modul.anwenden(v, 'haupt');
check('Reiter', v.tabDataList.map(t => t.label), ['Übersicht', 'Akte', 'Adressbuch', 'Finanzen', 'Gericht', 'Weitere']);
check('Reihenfolge nach Reitern', v.panelList.map(p => p.name + ':' + p.tabNumber),
    ['fristen:0', 'schriftstuecke:1', 'vorgaenge:1', 'institutionen:2', 'zahlungen:3', 'genehmigungen:4', 'meetings:5']);
check('erster Reiter aktiv, andere verborgen', [v.currentTab, v.panelList.filter(p => !p.tabHidden).map(p => p.name)], [0, ['fristen']]);
check('Reiterleiste beim ersten Panel', v.panelList[0].isTabsBeginning, true);

// Eigene Zuordnung und Reihenfolge des Benutzers
v = view({Betreuter: {haupt: ['zahlungen', 'vorgaenge', 'fristen'], seite: [], hidden: [], reiter: {zahlungen: 'uebersicht'}}},
    ['fristen', 'vorgaenge', 'zahlungen']);
modul.anwenden(v, 'haupt');
check('eigene Zuordnung', v.panelList.map(p => p.name + ':' + p.tabNumber), ['zahlungen:0', 'fristen:0', 'vorgaenge:1']);
check('ohne ungenutzte „Weitere“', v.tabDataList.length, 5);

// Gemerkter Reiter
modul.reiterMerken(v, 1);
v = view({}, ['fristen', 'vorgaenge']);
modul.anwenden(v, 'haupt');
check('gemerkter Reiter', v.currentTab, 1);

// Bereich ohne Reiter bleibt unverändert
v = view({}, ['a', 'b']);
v.getMetadata = () => ({get: () => null});
modul.anwenden(v, 'haupt');
check('ohne Reiter: keine Tabs', [v.hasTabs, v.panelList.map(p => p.tabNumber)], [undefined, [undefined, undefined]]);
console.log(fehler ? `\n${fehler} Fehler` : "\nAlle Tests bestanden.");
process.exit(fehler ? 1 : 0);
