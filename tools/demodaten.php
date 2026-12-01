<?php
/*
 * Beispielbestand zum Ausprobieren der Erweiterung „Betreuung“ – frei erfunden („Musterstadt“).
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Aufruf (im Repo):
 *   php tools/demodaten.php anlegen     [ESPO_DIR]   # Beispielbestand anlegen
 *   php tools/demodaten.php entfernen   [ESPO_DIR]   # alles wieder entfernen (EspoCRM und paperless)
 * ESPO_DIR: EspoCRM-Ordner, Standard ~/Sites/espocrm. paperless und ONLYOFFICE müssen laufen.
 *
 * Alle angelegten IDs stehen in <ESPO_DIR>/data/betreuung-demodaten.json; „entfernen“ löscht genau diese,
 * dazu Aufgaben, Verlaufseinträge, Abrechnungen und Dokumente der Beispielpersonen. Echte Daten bleiben.
 */

$aktion = $argv[1] ?? '';
$espoDir = rtrim($argv[2] ?? getenv('HOME') . '/Sites/espocrm', '/');

if (!in_array($aktion, ['anlegen', 'entfernen'], true) || !is_file("$espoDir/bootstrap.php")) {
    fwrite(STDERR, "Aufruf: php tools/demodaten.php anlegen|entfernen [ESPO_DIR]\n");
    exit(1);
}

chdir($espoDir);
require 'bootstrap.php';
require 'vendor/autoload.php';

use Espo\Modules\Betreuung\Tools;

$app = new Espo\Core\Application();
$app->setupSystemUser();
$c = $app->getContainer();
$em = $c->getByClass(Espo\ORM\EntityManager::class);
$f = $c->getByClass(Espo\Core\InjectableFactory::class);
$paperless = $f->create(Tools\Paperless\Client::class);
$manifestDatei = "$espoDir/data/betreuung-demodaten.json";
$eingang = getenv('HOME') . '/Betreuung-Dienste/paperless-eingang';

function out(string $text): void { echo $text, "\n"; }

// ------------------------------------------------------------------------------------------- entfernen
if ($aktion === 'entfernen') {
    if (!is_file($manifestDatei)) {
        out('Kein Beispielbestand angelegt.');
        exit(0);
    }

    $m = json_decode(file_get_contents($manifestDatei), true);
    $loesche = fn (string $typ, string $id) => $em->getEntityById($typ, $id) && $em->getRDBRepository($typ)->deleteFromDb($id);
    $personen = $m['Betreuter'] ?? [];

    $vorgaenge = array_map(fn ($e) => $e->getId(), iterator_to_array($em->getRDBRepository('Case')->where(['betreuterId' => $personen])->find()));
    $paperlessIds = [];

    foreach ($em->getRDBRepository('Document')->distinct()->join('betreute')->where(['betreute.id' => $personen])->find() as $d) {
        if ($d->get('paperlessId')) {
            $paperlessIds[] = (int) $d->get('paperlessId');
        }

        if ($d->get('fileId') && ($a = $em->getEntityById('Attachment', $d->get('fileId')))) {
            $em->removeEntity($a);
        }

        $loesche('Document', $d->getId());
    }

    foreach ($em->getRDBRepository('BetreuungAbrechnung')->where(['betreuterId' => $personen])->find() as $a) {
        $loesche('BetreuungAbrechnung', $a->getId());
    }

    foreach ($em->getRDBRepository('Task')->where(['OR' => [['parentId' => array_merge($personen, $vorgaenge)], ['name*' => '%Demo-%']]])->find() as $t) {
        $loesche('Task', $t->getId());
    }

    foreach ($em->getRDBRepository('Note')->where(['parentId' => array_merge($personen, $vorgaenge)])->find() as $n) {
        $loesche('Note', $n->getId());
    }

    // paperless: Dokumente der Beispielpersonen und alle „Demo-…“-Scans, auch aus dem Papierkorb
    $tags = [];

    foreach ($personen as $id) {
        if (($p = $em->getEntityById('Betreuter', $id)) && $p->get('paperlessTagId')) {
            $tags[] = (int) $p->get('paperlessTagId');
        }
    }

    foreach ($tags as $tag) {
        foreach ($paperless->all('documents/', ['tags__id__all' => $tag, 'fields' => 'id']) as $d) {
            $paperlessIds[] = (int) $d['id'];
        }
    }

    foreach ($paperless->all('documents/', ['title__istartswith' => 'Demo-', 'fields' => 'id']) as $d) {
        $paperlessIds[] = (int) $d['id'];
    }

    foreach (array_unique($paperlessIds) as $id) {
        try { $paperless->json('DELETE', "documents/$id/"); } catch (Throwable) {}
    }

    $papierkorb = array_column(array_filter($paperless->json('GET', 'trash/')['results'] ?? [],
        fn ($d) => in_array($d['id'], $paperlessIds, true) || str_starts_with($d['title'], 'Demo-')), 'id');

    if ($papierkorb) {
        $paperless->json('POST', 'trash/', [], ['action' => 'empty', 'documents' => $papierkorb]);
    }

    foreach (glob("$eingang/Demo-*") ?: [] as $datei) {
        unlink($datei);
    }

    foreach ($vorgaenge as $id) {
        $loesche('Case', $id);
    }

    foreach (['Contact', 'Account', 'Betreuter'] as $typ) {
        foreach ($m[$typ] ?? [] as $id) {
            $e = $em->getEntityById($typ, $id);

            if (!$e) {
                continue;
            }

            $paperlessId = $typ === 'Betreuter' ? $e->get('paperlessTagId') : $e->get('paperlessKorrespondentId');

            if ($paperlessId) {
                try { $paperless->json('DELETE', ($typ === 'Betreuter' ? 'tags' : 'correspondents') . "/$paperlessId/"); } catch (Throwable) {}
            }

            $loesche($typ, $id);
        }
    }

    // Verknüpfungen auf gelöschte Einträge
    $pdo = $em->getPDO();
    $pdo->exec('DELETE r FROM betreuter_institution r LEFT JOIN account a ON a.id = r.account_id LEFT JOIN betreuter b ON b.id = r.betreuter_id WHERE a.id IS NULL OR b.id IS NULL');
    $pdo->exec('DELETE r FROM betreuter_kontakt r LEFT JOIN contact c ON c.id = r.contact_id LEFT JOIN betreuter b ON b.id = r.betreuter_id WHERE c.id IS NULL OR b.id IS NULL');
    $pdo->exec('DELETE r FROM betreuter_dokument r LEFT JOIN betreuter b ON b.id = r.betreuter_id WHERE b.id IS NULL');

    unlink($manifestDatei);
    out('Beispielbestand entfernt: ' . count($personen) . ' Personen, ' . count($vorgaenge) . ' Vorgänge, '
        . count(array_unique($paperlessIds)) . ' paperless-Dokumente und alle zugehörigen Einträge.');
    exit(0);
}

// ------------------------------------------------------------------------------------------- anlegen
if (is_file($manifestDatei)) {
    out('Der Beispielbestand ist schon angelegt. Erst „entfernen“, dann neu „anlegen“.');
    exit(1);
}

$m = ['Betreuter' => [], 'Account' => [], 'Contact' => []];
$speichern = function () use (&$m, $manifestDatei) {
    file_put_contents($manifestDatei, json_encode($m, JSON_PRETTY_PRINT));
};
$ich = $em->getRDBRepository('User')->where(['type' => 'admin', 'isActive' => true, 'userName!=' => 'system'])->order('createdAt')->findOne();
$team = $em->getRDBRepository('Team')->where(['name' => 'Vertretungsgruppe A'])->findOne();
$zuweisung = ['assignedUserId' => $ich->getId(), 'teamsIds' => $team ? [$team->getId()] : []];
$neu = function (string $typ, array $daten) use ($em, &$m, $speichern, $zuweisung) {
    $e = $em->createEntity($typ, $daten + ($typ === 'Betreuter' || $typ === 'Case' ? $zuweisung : ['assignedUserId' => $zuweisung['assignedUserId']]));

    if (isset($m[$typ])) {
        $m[$typ][] = $e->getId();
        $speichern();
    }

    return $em->getEntityById($typ, $e->getId());
};
$adresse = fn (string $strasse, string $plz, string $ort, string $feld = 'billingAddress') =>
    ["{$feld}Street" => $strasse, "{$feld}PostalCode" => $plz, "{$feld}City" => $ort];

out('Adressbuch …');
$gericht = $neu('Account', ['name' => 'Amtsgericht Musterstadt – Betreuungsgericht', 'institutionsart' => 'Betreuungsgericht'] + $adresse('Gerichtsplatz 1', '12345', 'Musterstadt'));
$jobcenter = $neu('Account', ['name' => 'Jobcenter Kreis Musterland', 'institutionsart' => 'Jobcenter'] + $adresse('Kreishausstraße 10', '12340', 'Musterland'));
$jcStelle = $neu('Account', ['name' => 'Geschäftsstelle Musterstadt', 'institutionsart' => 'Jobcenter', 'uebergeordnetId' => $jobcenter->getId()] + $adresse('Bahnhofstraße 5', '12345', 'Musterstadt'));
$aok = $neu('Account', ['name' => 'AOK Musterland', 'institutionsart' => 'Krankenkasse'] + $adresse('Gesundheitsweg 2', '12346', 'Musterstadt'));
$pflegekasse = $neu('Account', ['name' => 'Pflegekasse', 'institutionsart' => 'Pflegekasse', 'uebergeordnetId' => $aok->getId()] + $adresse('Gesundheitsweg 2', '12346', 'Musterstadt'));
$heim = $neu('Account', ['name' => 'Haus Lindenhof – Seniorenwohnen', 'institutionsart' => 'Einrichtung/Heim'] + $adresse('Lindenallee 12', '12347', 'Musterstadt'));
$sparkasse = $neu('Account', ['name' => 'Sparkasse Musterstadt', 'institutionsart' => 'Bank/Sparkasse'] + $adresse('Marktplatz 3', '12345', 'Musterstadt'));
$versicherung = $neu('Account', ['name' => 'Muster Versicherung AG', 'institutionsart' => 'Sonstige'] + $adresse('Postfach 1000', '12300', 'Versicherungsstadt'));
$praxis = $neu('Account', ['name' => 'Hausarztpraxis Dr. Meier', 'institutionsart' => 'Arztpraxis/Klinik'] + $adresse('Am Park 4', '12345', 'Musterstadt'));

$schulz = $neu('Contact', ['firstName' => 'Sabine', 'lastName' => 'Schulz', 'accountId' => $jcStelle->getId(), 'rolle' => 'Sachbearbeiter/in', 'title' => 'Leistungsabteilung Team 3']);
$becker = $neu('Contact', ['firstName' => 'Jonas', 'lastName' => 'Becker', 'accountId' => $pflegekasse->getId(), 'rolle' => 'Sachbearbeiter/in']);
$meier = $neu('Contact', ['firstName' => 'Dr. Claudia', 'lastName' => 'Meier', 'accountId' => $praxis->getId(), 'rolle' => 'Arzt/Ärztin']);
$weber = $neu('Contact', ['firstName' => 'Petra', 'lastName' => 'Weber', 'accountId' => $heim->getId(), 'rolle' => 'Pflegekraft', 'title' => 'Pflegedienstleitung']);
$tochter = $neu('Contact', ['firstName' => 'Anna', 'lastName' => 'Beispiel', 'rolle' => 'Angehörige/r'] + $adresse('Rosenweg 8', '12349', 'Nachbarort', 'address'));
$vermieter = $neu('Contact', ['firstName' => 'Klaus', 'lastName' => 'Hausmann', 'rolle' => 'Sonstige'] + $adresse('Hauptstraße 20', '12345', 'Musterstadt', 'address'));

out('Betreute Personen …');
$erika = $neu('Betreuter', ['firstName' => 'Erika', 'lastName' => 'Beispiel', 'geburtsdatum' => '1948-03-12', 'aktenzeichen' => 'XVII 101/25',
    'status' => 'Aktiv', 'bestellungsdatum' => '2026-01-15', 'ueberpruefungBis' => '2032-01-15',
    'aufgabenkreise' => ['Vermögenssorge', 'Gesundheitssorge', 'Aufenthaltsbestimmung', 'Behörden-/Ämterangelegenheiten'],
    'wohnform' => 'Stationäre Einrichtung', 'verguetung' => 'Mittellos (Staatskasse)', 'betreuungsgerichtId' => $gericht->getId()]
    + $adresse('Lindenallee 12', '12347', 'Musterstadt', 'address'));
$max = $neu('Betreuter', ['firstName' => 'Max', 'lastName' => 'Mustermann', 'geburtsdatum' => '1971-07-05', 'aktenzeichen' => 'XVII 202/24',
    'status' => 'Aktiv', 'bestellungsdatum' => '2025-06-10', 'ueberpruefungBis' => '2031-06-10',
    'aufgabenkreise' => ['Vermögenssorge', 'Wohnungsangelegenheiten', 'Behörden-/Ämterangelegenheiten', 'Entgegennahme/Öffnen der Post'],
    'wohnform' => 'Eigene Wohnung', 'verguetung' => 'Nicht mittellos (Betreute Person)', 'betreuungsgerichtId' => $gericht->getId()]
    + $adresse('Hauptstraße 20', '12345', 'Musterstadt', 'address'));
$lena = $neu('Betreuter', ['firstName' => 'Lena', 'lastName' => 'Probst', 'geburtsdatum' => '1990-11-22', 'aktenzeichen' => 'XVII 303/26',
    'status' => 'Aktiv', 'bestellungsdatum' => '2026-09-02', 'ueberpruefungBis' => '2033-09-02',
    'aufgabenkreise' => ['Gesundheitssorge', 'Vertretung gegenüber Sozialleistungsträgern'],
    'wohnform' => 'Gleichgestellte ambulante Wohnform', 'verguetung' => 'Mittellos (Staatskasse)', 'betreuungsgerichtId' => $gericht->getId()]
    + $adresse('Wohngruppe Am Bach, Bachweg 3', '12348', 'Musterstadt', 'address'));
$em->getRDBRepository('Betreuter')->getRelation($erika, 'kontakte')->relate($tochter);
$em->getRDBRepository('Betreuter')->getRelation($erika, 'institutionen')->relate($heim);

out('Vorgänge …');
$vorlage = $em->getRDBRepository('BetreuungAbrechnungsvorlage')->where(['art' => 'Berufsbetreuer', 'verguetungsstufe' => '2', 'aktiv' => true])->findOne();
$rb = fn ($p, $beginn) => $neu('Case', ['name' => 'Rechtliche Betreuung', 'vorgangsart' => 'Rechtliche Betreuung', 'betreuterId' => $p->getId(),
    'betreuungBeginn' => $beginn, 'abrechnungsvorlageId' => $vorlage?->getId(), 'status' => 'Offen']);
$fall = fn ($p, $name, $art, $konto = null, $kontakte = []) => $neu('Case', ['name' => $name, 'vorgangsart' => $art, 'betreuterId' => $p->getId(),
    'status' => 'Offen', 'accountId' => $konto?->getId(), 'contactsIds' => array_map(fn ($k) => $k->getId(), $kontakte)]);
$rbErika = $rb($erika, '2026-01-15');
$rbMax = $rb($max, '2025-06-10');
$rbLena = $rb($lena, '2026-09-02');
$grundsicherung = $fall($max, 'Jobcenter Kreis Musterland – Bürgergeld', 'Behörden und Sozialleistungen', $jcStelle, [$schulz]);
$miete = $fall($max, 'Hausmann – Mietwohnung Hauptstraße 20', 'Wohnen', null, [$vermieter]);
$haftpflicht = $fall($max, 'Muster Versicherung AG – Haftpflichtversicherung', 'Versicherungen', $versicherung);
$pflegegrad = $fall($erika, 'AOK Musterland – Pflegegrad', 'Gesundheitssorge', $pflegekasse, [$becker]);
$heimvertrag = $fall($erika, 'Haus Lindenhof – Heimvertrag', 'Wohnen', $heim, [$weber]);
$fall($lena, 'Pflegekasse – Antrag Pflegegrad', 'Gesundheitssorge', $pflegekasse);

out('Vergütungsabrechnung (Entwurf) für Max Mustermann …');
try {
    $f->create(Tools\Verguetung\AbrechnungService::class)->naechsteAbrechnung($rbMax->getId());
} catch (Throwable $e) {
    out('  übersprungen: ' . $e->getMessage());
}

// ---- Scans: als PDF in den Eingangsordner, paperless liest sie ein
$pdf = function (string $html): string {
    $d = new Dompdf\Dompdf();
    $d->loadHtml('<html><body style="font-family: DejaVu Sans; font-size: 10.5pt; line-height: 1.4">' . $html . '</body></html>');
    $d->render();

    return $d->output();
};
$brief = fn (string $absender, string $an, string $datum, string $betreff, string $text, string $az = '') => $pdf(
    "<p style='font-size:8pt'><u>$absender</u></p><p>$an</p><p style='text-align:right'>Musterstadt, den $datum</p>"
    . ($az ? "<p>Ihr Zeichen: $az</p>" : '') . "<p><b>$betreff</b></p>$text<p>Mit freundlichen Grüßen<br>im Auftrag</p>");
$anBetreuer = 'Betreuungsbüro<br>z. Hd. rechtliche Betreuung<br>Musterweg 1<br>12345 Musterstadt';

$scans = [
    // zugeordnet (wie über den Posteingang)
    'Demo-Mietvertrag-Nebenkosten.pdf' => [$brief('Klaus Hausmann · Hauptstraße 20 · 12345 Musterstadt', $anBetreuer, '04.11.2026',
        'Nebenkostenabrechnung 2025 – Mieter Max Mustermann', '<p>anbei erhalten Sie die Nebenkostenabrechnung 2025 für die Wohnung von Herrn Max Mustermann. Es ergibt sich eine Nachzahlung von 184,20 €.</p>'),
        ['person' => $max, 'absender' => $vermieter, 'vorgang' => $miete, 'titel' => 'Nebenkostenabrechnung 2025', 'datum' => '2026-11-04']],
    'Demo-Versicherungsschein.pdf' => [$brief('Muster Versicherung AG · Postfach 1000 · 12300 Versicherungsstadt', $anBetreuer, '18.10.2026',
        'Versicherungsschein Privathaftpflicht – Versicherungsnehmer Max Mustermann', '<p>wir bestätigen den Versicherungsschutz für Herrn Max Mustermann ab dem 01.11.2026.</p>'),
        ['person' => $max, 'absender' => $versicherung, 'vorgang' => $haftpflicht, 'titel' => 'Versicherungsschein Privathaftpflicht', 'datum' => '2026-10-18']],
    'Demo-Pflegegutachten.pdf' => [$brief('AOK Musterland – Pflegekasse · Gesundheitsweg 2 · 12346 Musterstadt', $anBetreuer, '02.11.2026',
        'Gutachten zur Feststellung der Pflegebedürftigkeit – Erika Beispiel', '<p>anliegend übersenden wir das Gutachten des Medizinischen Dienstes für Frau Erika Beispiel. Ansprechpartner: Jonas Becker.</p>', 'XVII 101/25'),
        ['person' => $erika, 'absender' => $pflegekasse, 'ansprechpartner' => $becker, 'vorgang' => $pflegegrad, 'titel' => 'Pflegegutachten', 'datum' => '2026-11-02']],
    // bleiben im Posteingang
    'Demo-Bescheid-Jobcenter.pdf' => [$brief('Jobcenter Kreis Musterland · Geschäftsstelle Musterstadt · Bahnhofstraße 5 · 12345 Musterstadt',
        'Herrn<br>Max Mustermann<br>c/o Betreuungsbüro<br>Musterweg 1<br>12345 Musterstadt', '24.11.2026',
        'Bescheid über die Weiterbewilligung von Bürgergeld', '<p>Sehr geehrter Herr Mustermann,</p><p>für den Bewilligungszeitraum 01.12.2026 bis 30.11.2027 werden Ihnen Leistungen in Höhe von monatlich 1.012,00 € bewilligt. Ansprechpartnerin: Sabine Schulz, Leistungsabteilung Team 3.</p>'
        . '<p><b>Rechtsbehelfsbelehrung</b><br>Gegen diesen Bescheid kann innerhalb eines Monats nach Bekanntgabe Widerspruch erhoben werden.</p>', 'XVII 202/24'), null],
    'Demo-Heimkostenabrechnung.pdf' => [$brief('Haus Lindenhof – Seniorenwohnen · Lindenallee 12 · 12347 Musterstadt', $anBetreuer, '27.11.2026',
        'Heimkostenabrechnung November 2026 – Bewohnerin Erika Beispiel', '<p>wir übersenden die Abrechnung für November 2026 für Frau Erika Beispiel. Eigenanteil: 2.311,40 €.</p>'), null],
    'Demo-Arztbrief.pdf' => [$brief('Hausarztpraxis Dr. Meier · Am Park 4 · 12345 Musterstadt', $anBetreuer, '26.11.2026',
        'Befundbericht', '<p>wie besprochen erhalten Sie den Befundbericht unserer gemeinsamen Patientin. Eine Kontrolle ist in drei Monaten vorgesehen.</p>'), null],
];

out('Scans in den Eingangsordner …');
@mkdir($eingang, 0777, true);

foreach ($scans as $datei => [$inhalt]) {
    file_put_contents("$eingang/$datei", $inhalt);
}

$titel = fn (string $datei) => pathinfo($datei, PATHINFO_FILENAME);
$gefunden = [];

for ($i = 0; $i < 60 && count($gefunden) < count($scans); $i++) {
    sleep(3);

    foreach (array_keys($scans) as $datei) {
        $treffer = $paperless->json('GET', 'documents/', ['title__iexact' => $titel($datei), 'fields' => 'id'])['results'][0] ?? null;

        if ($treffer) {
            $gefunden[$datei] = (int) $treffer['id'];
        }
    }
}

out('  eingelesen: ' . count($gefunden) . ' von ' . count($scans));

$posteingang = $f->create(Tools\Posteingang\Service::class);

foreach ($scans as $datei => [, $zuordnung]) {
    if (!$zuordnung || !isset($gefunden[$datei])) {
        continue;
    }

    $posteingang->assign($gefunden[$datei], (object) [
        'betreuterId' => $zuordnung['person']->getId(),
        'title' => $zuordnung['titel'],
        'correspondentId' => $zuordnung['absender']->getEntityType() . ':' . $zuordnung['absender']->getId(),
        'ansprechpartnerId' => isset($zuordnung['ansprechpartner']) ? $zuordnung['ansprechpartner']->getId() : null,
        'empfaenger' => 'ich',
        'created' => $zuordnung['datum'],
        'vorgang' => (object) ['mode' => 'existing', 'id' => $zuordnung['vorgang']->getId()],
        'task' => (object) ['enabled' => false],
    ]);
}

// ---- Eigene Dokumente: Brief (abgelegt) und Aktennotiz
out('Brief und Aktennotiz …');
$oo = $f->create(Tools\Onlyoffice\OnlyofficeService::class);
$standardbrief = $em->getRDBRepository('BetreuungBriefvorlage')->where(['aktiv' => true])->order('name')->findOne();

try {
    $briefDok = $oo->briefErstellen((object) ['betreuterId' => $max->getId(), 'vorgangId' => $grundsicherung->getId(),
        'vorlageId' => $standardbrief?->getId() ?? 'leer', 'absender' => 'User:' . $ich->getId(),
        'empfaenger' => 'Contact:' . $schulz->getId(), 'betreff' => 'Weiterbewilligungsantrag Bürgergeld']);
    $f->create(Tools\Paperless\DokumentArchiv::class)->ablegen($briefDok->getId());
    $oo->briefErstellen((object) ['betreuterId' => $erika->getId(), 'vorlageId' => 'leer', 'absender' => 'User:' . $ich->getId(),
        'empfaenger' => 'User:' . $ich->getId(), 'betreff' => 'Aktennotiz Besuch im Haus Lindenhof']);
} catch (Throwable $e) {
    out('  übersprungen (läuft ONLYOFFICE?): ' . $e->getMessage());
}

// Personen-Tags kennen die Beispielpersonen erst jetzt – Fristen des Bescheids nachholen
try {
    $f->create(Tools\Fristen\WebhookService::class)->catchUp(2);
} catch (Throwable) {
}

out('');
out('Fertig. Beispielbestand in EspoCRM und paperless:');
out('  Betreute Personen: Erika Beispiel, Max Mustermann, Lena Probst');
out('  Posteingang: 3 Scans (Bescheid Jobcenter mit Rechtsbehelfsbelehrung, Heimkostenabrechnung, Arztbrief)');
out('  Entfernen: php tools/demodaten.php entfernen');
