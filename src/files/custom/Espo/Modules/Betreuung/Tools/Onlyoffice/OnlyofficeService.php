<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Onlyoffice;

use Espo\Core\Acl;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Log;
use Espo\Entities\User;
use Espo\Modules\Betreuung\Tools\Adressbuch\Organisation;
use Espo\Modules\Betreuung\Tools\Verguetung\AbrechnungService;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use stdClass;

/**
 * ONLYOFFICE Docs (Community Edition) als Editor für Dokumente in EspoCRM.
 *
 *  - Editor: Der Browser lädt api.js vom Document Server und bekommt eine mit JWT signierte Konfiguration.
 *  - Datei: Der Document Server holt die Datei über einen Einstiegspunkt mit befristetem HMAC-Token.
 *  - Speichern: Der Document Server meldet sich am Rückkanal (JWT-geprüft), EspoCRM lädt die geänderte Datei
 *    und hängt sie als neue Fassung an das Dokument.
 *  - Briefe: Word-Vorlage mit Platzhaltern + Daten der betreuten Person → neues Dokument.
 */
class OnlyofficeService
{
    public const INTEGRATION = 'Onlyoffice';
    public const VORLAGE = 'BetreuungBriefvorlage';
    private const TOKEN_GUELTIG = 86400;

    private const TYPEN = [
        'docx' => 'word', 'doc' => 'word', 'odt' => 'word', 'rtf' => 'word', 'txt' => 'word',
        'xlsx' => 'cell', 'xls' => 'cell', 'ods' => 'cell', 'csv' => 'cell',
        'pptx' => 'slide', 'ppt' => 'slide', 'odp' => 'slide',
        'pdf' => 'pdf',
    ];
    private const BEARBEITBAR = ['docx', 'xlsx', 'pptx'];

    public function __construct(
        private EntityManager $entityManager,
        private Acl $acl,
        private User $user,
        private Config $config,
        private Log $log,
        private Jwt $jwt,
        private DocxMerge $merge,
        private \Espo\Modules\Betreuung\Tools\Adressbuch\Organisation $organisation,
    ) {}

    /**
     * Editor-Konfiguration für ein Dokument.
     *
     * @throws Forbidden
     * @throws NotFound
     * @throws BadRequest
     * @throws Error
     */
    public function editor(string $documentId): stdClass
    {
        $s = $this->settings();
        $doc = $this->entityManager->getEntityById('Document', $documentId);

        if (!$doc) {
            throw new NotFound();
        }

        if (!$this->acl->checkEntityRead($doc)) {
            throw new Forbidden();
        }

        $att = $doc->get('fileId') ? $this->entityManager->getEntityById('Attachment', $doc->get('fileId')) : null;

        if (!$att) {
            throw new BadRequest('Das Dokument hat keine Datei.');
        }

        $ext = strtolower(pathinfo((string) $att->get('name'), PATHINFO_EXTENSION));

        if (!isset(self::TYPEN[$ext])) {
            throw new BadRequest("Dateien vom Typ .$ext kann ONLYOFFICE nicht öffnen.");
        }

        $bearbeiten = in_array($ext, self::BEARBEITBAR, true) && $this->acl->checkEntityEdit($doc);

        if (!$doc->get('onlyofficeKey')) {
            $doc->set('onlyofficeKey', $this->neuerKey());
            $this->entityManager->saveEntity($doc, ['skipModifiedBy' => true, 'silent' => true]);
        }

        $config = [
            'documentType' => self::TYPEN[$ext],
            'document' => [
                'fileType' => $ext,
                'key' => $doc->get('onlyofficeKey'),
                'title' => $att->get('name'),
                'url' => $s['espoUrl'] . '/?entryPoint=betreuungOnlyofficeDatei&id=' . $att->getId()
                    . '&t=' . $this->dateiToken($att->getId()),
                'permissions' => ['edit' => $bearbeiten, 'download' => true, 'print' => true, 'comment' => $bearbeiten],
            ],
            'editorConfig' => [
                'mode' => $bearbeiten ? 'edit' : 'view',
                'lang' => 'de',
                'region' => 'de-DE',
                'user' => ['id' => $this->user->getId(), 'name' => $this->user->get('name')],
                'customization' => ['forcesave' => true, 'compactHeader' => true],
            ],
        ];

        if ($bearbeiten) {
            $config['editorConfig']['callbackUrl'] = $s['espoUrl'] . '/api/v1/Betreuung/onlyoffice/rueckmeldung?dokument='
                . urlencode($doc->getId());
        }

        $config['token'] = $this->jwt->encode($config, $s['secret']);

        return (object) [
            'apiUrl' => $s['url'] . '/web-apps/apps/api/documents/api.js',
            'config' => $config,
            'documentName' => $doc->get('name'),
        ];
    }

    /**
     * Rückmeldung des Document Servers (ohne Anmeldung, durch JWT gesichert).
     *
     * @throws Forbidden
     * @throws Error
     */
    public function rueckmeldung(string $documentId, stdClass $body, ?string $authorization): void
    {
        $s = $this->settings();
        $daten = null;

        if (!empty($body->token)) {
            $daten = $this->jwt->decode((string) $body->token, $s['secret']);
        } elseif ($authorization && str_starts_with($authorization, 'Bearer ')) {
            $daten = $this->jwt->decode(substr($authorization, 7), $s['secret'])['payload'] ?? null;
        }

        if (!is_array($daten)) {
            throw new Forbidden('ONLYOFFICE: Rückmeldung nicht signiert.');
        }

        $status = (int) ($daten['status'] ?? 0);

        if (!in_array($status, [2, 6], true)) {
            return; // 1 = wird bearbeitet, 4 = ohne Änderung geschlossen, 3/7 = Fehler beim Speichern
        }

        $doc = $this->entityManager->getEntityById('Document', $documentId);

        if (!$doc || ($daten['key'] ?? null) !== $doc->get('onlyofficeKey')) {
            $this->log->warning("Betreuung/ONLYOFFICE: Rückmeldung für unbekannte Sitzung (Dokument $documentId) verworfen.");

            return;
        }

        $url = (string) ($daten['url'] ?? '');

        if ($s['internalUrl'] && str_starts_with($url, $s['url'])) {
            $url = $s['internalUrl'] . substr($url, strlen($s['url']));
        }

        $inhalt = $this->lade($url);
        $alt = $this->entityManager->getEntityById('Attachment', (string) $doc->get('fileId'));

        $neu = $this->entityManager->createEntity('Attachment', [
            'name' => $alt?->get('name') ?? ($doc->get('name') . '.docx'),
            'type' => $alt?->get('type') ?? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'role' => 'Attachment',
            'relatedType' => 'Document',
            'relatedId' => $doc->getId(),
            'field' => 'file',
            'contents' => $inhalt,
        ]);

        $doc->set('fileId', $neu->getId());

        if ($status === 2) {
            // Sitzung beendet: nächste Bearbeitung startet mit der gespeicherten Fassung.
            $doc->set('onlyofficeKey', $this->neuerKey());
        }

        $userId = $daten['users'][0] ?? null;
        $bearbeiter = $userId ? $this->entityManager->getEntityById('User', $userId) : null;

        // Sitzung beendet (Status 2): Liegt das Dokument in paperless, entsteht dort eine neue Fassung
        // (Hook Document/PaperlessFassung). Zwischenspeichern (Status 6) erzeugt keine.
        $this->entityManager->saveEntity($doc, array_filter([
            'modifiedById' => $bearbeiter?->getId(),
            'betreuungNeueFassung' => $status === 2 ? ($bearbeiter?->get('name') ?? true) : null,
        ]));
    }

    /**
     * Für das Formular „Brief schreiben“: Vorlagen, mögliche Absender und Empfänger.
     *
     * @throws Forbidden
     * @throws NotFound
     */
    public function briefOptionen(string $betreuterId, ?string $vorgangId = null): stdClass
    {
        $p = $this->lesbar('Betreuter', $betreuterId);
        $eintrag = fn (Entity $e, string $label) => ['id' => $e->getEntityType() . ':' . $e->getId(), 'name' => "$label: " . $e->get('name')];
        $empfaenger = [$eintrag($p, 'Betreute Person')];
        $vorgang = $vorgangId ? $this->lesbar('Case', $vorgangId) : null;
        $repo = fn (string $typ) => $this->entityManager->getRDBRepository($typ);

        // Organisationen von Person (Gericht, Institutionen) und Vorgang – jeweils mit Einheiten und Ansprechpartnern
        $organisationen = [];

        foreach (array_filter([$p->get('betreuungsgerichtId'), $vorgang?->get('accountId')]) as $id) {
            $organisationen[$id] = $this->entityManager->getEntityById('Account', $id);
        }

        foreach ($repo('Betreuter')->getRelation($p, 'institutionen')->find() as $a) {
            $organisationen[$a->getId()] = $a;
        }

        foreach (array_filter($organisationen) as $org) {
            if (!$this->acl->checkEntityRead($org)) {
                continue;
            }

            $istGericht = $org->getId() === $p->get('betreuungsgerichtId');
            $empfaenger[] = $eintrag($org, $istGericht ? 'Gericht' : 'Institution');
            $einheiten = iterator_to_array($repo('Account')->where(['uebergeordnetId' => $org->getId()])->order('name')->find());

            foreach ($einheiten as $einheit) {
                if ($this->acl->checkEntityRead($einheit)) {
                    $empfaenger[] = ['id' => 'Account:' . $einheit->getId(), 'name' => 'Institution: ' . $einheit->get('name')];
                }
            }

            foreach ([$org, ...$einheiten] as $stelle) {
                foreach ($repo('Contact')->where(['accountId' => $stelle->getId()])->order('lastName')->find() as $k) {
                    if ($this->acl->checkEntityRead($k)) {
                        $empfaenger[] = ['id' => 'Contact:' . $k->getId(), 'name' => 'Ansprechpartner: ' . $k->get('name') . ' (' . $stelle->get('name') . ')'];
                    }
                }
            }
        }

        // Privatpersonen von Person und Vorgang
        $privat = iterator_to_array($repo('Betreuter')->getRelation($p, 'kontakte')->find());

        if ($vorgang) {
            $privat = [...$privat, ...iterator_to_array($repo('Case')->getRelation($vorgang, 'contacts')->find())];
        }

        foreach ($privat as $k) {
            if ($this->acl->checkEntityRead($k)) {
                $empfaenger[] = $eintrag($k, 'Kontakt');
            }
        }

        $empfaenger[] = ['id' => 'User:' . $this->user->getId(), 'name' => 'Ich (intern, z. B. Aktennotiz)'];

        $vorlagen = [];

        foreach ($this->entityManager->getRDBRepository(self::VORLAGE)->where(['aktiv' => true])->order('name')->find() as $v) {
            $vorlagen[] = ['id' => $v->getId(), 'name' => $v->get('name')];
        }

        $eindeutig = [];

        foreach ($empfaenger as $e) {
            $eindeutig[$e['id']] ??= $e;
        }

        // Übriges Adressbuch, damit auch noch nicht verknüpfte Empfänger zu finden sind (der Brief verknüpft sie dann)
        foreach ($repo('Account')->order('name')->find() as $a) {
            if (!isset($eindeutig['Account:' . $a->getId()]) && $this->acl->checkEntityRead($a)) {
                $eindeutig['Account:' . $a->getId()] = ['id' => 'Account:' . $a->getId(), 'name' => 'Institution: ' . $a->get('name'),
                    'gruppe' => 'Adressbuch'];
            }
        }

        foreach ($repo('Contact')->order('lastName')->find() as $k) {
            if (!isset($eindeutig['Contact:' . $k->getId()]) && $this->acl->checkEntityRead($k)) {
                $eindeutig['Contact:' . $k->getId()] = ['id' => 'Contact:' . $k->getId(), 'name' => ($k->get('accountId')
                    ? 'Ansprechpartner: ' . $k->get('name') . ' (' . $k->get('accountName') . ')' : 'Kontakt: ' . $k->get('name')),
                    'gruppe' => 'Adressbuch'];
            }
        }

        return (object) [
            'absender' => [
                ['id' => 'User:' . $this->user->getId(), 'name' => 'Ich: ' . $this->user->get('name')],
                $eintrag($p, 'Betreute Person'),
            ],
            'empfaenger' => array_values($eindeutig),
            'vorlagen' => $vorlagen,
        ];
    }

    /**
     * Neuen Brief aus einer Vorlage erzeugen und als Dokument (Ausgang) der betreuten Person ablegen.
     *
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     */
    public function briefErstellen(stdClass $data): Entity
    {
        if (!$this->acl->checkScope('Document', Acl\Table::ACTION_CREATE)) {
            throw new Forbidden('Keine Berechtigung, Dokumente anzulegen.');
        }

        $p = $this->lesbar('Betreuter', (string) ($data->betreuterId ?? ''));
        $absender = $this->beteiligter((string) ($data->absender ?? ''), 'Absender');
        $empfaenger = $this->beteiligter((string) ($data->empfaenger ?? ''), 'Empfänger');
        $vorgang = !empty($data->vorgangId) ? $this->lesbar('Case', (string) $data->vorgangId) : null;
        $betreff = trim((string) ($data->betreff ?? ''));
        $leer = in_array((string) ($data->vorlageId ?? ''), ['', 'leer'], true);

        if ($leer) {
            $docx = $this->leeresDocx();
            $titel = $betreff !== '' ? $betreff : 'Neues Dokument';
        } else {
            $vorlage = $this->lesbar(self::VORLAGE, (string) $data->vorlageId);
            $datei = $vorlage->get('dateiId') ? $this->entityManager->getEntityById('Attachment', $vorlage->get('dateiId')) : null;

            $endung = $datei ? strtolower(pathinfo((string) $datei->get('name'), PATHINFO_EXTENSION)) : '';

            if (!in_array($endung, DocxMerge::ENDUNGEN, true)) {
                throw new BadRequest('Die Briefvorlage braucht eine Word-Datei (.docx, .docm, .dotx oder .dotm).');
            }

            $docx = $this->merge->merge(
                $this->entityManager->getRDBRepository('Attachment')->getContents($datei),
                $this->werte($p, $absender, $empfaenger, $vorgang, $betreff)
            );
            $titel = $betreff !== '' ? $betreff : $vorlage->get('name');
        }

        // Richtung: an sich selbst = intern, von außen an mich = Eingang, sonst Ausgang
        $anMich = $empfaenger->getEntityType() === 'User';
        $richtung = $anMich ? ($absender->getEntityType() === 'User' ? 'Intern' : 'Eingang') : 'Ausgang';

        $name = mb_substr($titel . ($anMich ? '' : ' – ' . $empfaenger->get('name')) . ' – ' . date('d.m.Y'), 0, 200);

        $att = $this->entityManager->createEntity('Attachment', [
            'name' => preg_replace('/[\/\\\\:*?"<>|]+/', '-', $name) . '.docx',
            'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'role' => 'Attachment',
            'relatedType' => 'Document',
            'field' => 'file',
            'contents' => $docx,
        ]);

        // Ansprechpartner einer Institution: Empfänger ist die Institution, der Kontakt wird „z. Hd.“
        $ansprechpartner = $empfaenger->getEntityType() === 'Contact' && $empfaenger->get('accountId') ? $empfaenger : null;
        $empfaengerDok = $ansprechpartner ? ($this->entityManager->getEntityById('Account', $ansprechpartner->get('accountId')) ?? $empfaenger) : $empfaenger;

        $doc = $this->entityManager->createEntity('Document', [
            'name' => $name,
            'fileId' => $att->getId(),
            'status' => 'Active',
            'betreuteIds' => [$p->getId()],
            'vorgangId' => $vorgang?->getId(),
            'richtung' => $richtung,
            'absenderType' => $absender->getEntityType(),
            'absenderId' => $absender->getId(),
            'empfaengerType' => $empfaengerDok->getEntityType(),
            'empfaengerId' => $empfaengerDok->getId(),
            'ansprechpartnerId' => $ansprechpartner?->getId(),
            'dokumentDatum' => date('Y-m-d'),
            'assignedUserId' => $this->user->getId(),
            'teamsIds' => $p->getLinkMultipleIdList('teams'),
        ]);

        $att->set('relatedId', $doc->getId());
        $this->entityManager->saveEntity($att);

        return $doc;
    }

    /**
     * Leeres Word-Dokument (A4, Arial 11 pt, Ränder wie im Standardbrief).
     */
    private function leeresDocx(): string
    {
        $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $teile = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . "<Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"word/document.xml\"/></Relationships>",
            'word/_rels/document.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . "<Relationship Id=\"rId1\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>",
            'word/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . "<w:styles $ns><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii=\"Arial\" w:hAnsi=\"Arial\" w:cs=\"Arial\"/>"
                . '<w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="de-DE"/></w:rPr></w:rPrDefault>'
                . '<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="264" w:lineRule="auto"/></w:pPr></w:pPrDefault>'
                . '</w:docDefaults></w:styles>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . "<w:document $ns><w:body><w:p/><w:sectPr><w:pgSz w:w=\"11906\" w:h=\"16838\"/>"
                . '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1418" w:header="709" w:footer="709" w:gutter="0"/>'
                . '</w:sectPr></w:body></w:document>',
        ];

        $datei = tempnam(sys_get_temp_dir(), 'bt-leer');
        $zip = new \ZipArchive();
        $zip->open($datei, \ZipArchive::OVERWRITE);

        foreach ($teile as $name => $inhalt) {
            $zip->addFromString($name, $inhalt);
        }

        $zip->close();
        $docx = (string) file_get_contents($datei);
        @unlink($datei);

        return $docx;
    }

    /**
     * „Typ:id“ → lesbarer Beteiligter (Institution, Kontakt, betreute Person, Benutzer).
     *
     * @throws BadRequest
     * @throws Forbidden
     * @throws NotFound
     */
    private function beteiligter(string $wert, string $rolle): Entity
    {
        [$typ, $id] = array_pad(explode(':', $wert, 2), 2, '');

        if (!in_array($typ, ['Account', 'Contact', 'Betreuter', 'User'], true) || $id === '') {
            throw new BadRequest("Bitte einen $rolle wählen.");
        }

        return $typ === 'User' && $id === $this->user->getId() ? $this->user : $this->lesbar($typ, $id);
    }

    /**
     * Wandelt eine Office-Datei mit dem Document Server in PDF um.
     *
     * @throws Error
     */
    public function zuPdf(Entity $attachment): string
    {
        $s = $this->settings();
        $ext = strtolower(pathinfo((string) $attachment->get('name'), PATHINFO_EXTENSION));
        $anfrage = [
            'async' => false,
            'filetype' => $ext,
            'outputtype' => 'pdf',
            'key' => $this->neuerKey(),
            'title' => (string) $attachment->get('name'),
            'url' => $s['espoUrl'] . '/?entryPoint=betreuungOnlyofficeDatei&id=' . $attachment->getId()
                . '&t=' . $this->dateiToken($attachment->getId()),
        ];
        $anfrage['token'] = $this->jwt->encode($anfrage, $s['secret']);

        $ch = curl_init(($s['internalUrl'] ?: $s['url']) . '/converter');
        curl_setopt_array($ch, [
            CURLOPT_POSTFIELDS => json_encode($anfrage),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
        ]);
        $antwort = json_decode((string) curl_exec($ch), true);

        if (empty($antwort['endConvert']) || empty($antwort['fileUrl'])) {
            throw new Error('ONLYOFFICE: Umwandlung in PDF fehlgeschlagen (' . json_encode($antwort) . ').');
        }

        $url = (string) $antwort['fileUrl'];

        if ($s['internalUrl'] && str_starts_with($url, $s['url'])) {
            $url = $s['internalUrl'] . substr($url, strlen($s['url']));
        }

        return $this->lade($url);
    }

    public function dateiToken(string $attachmentId): string
    {
        $bis = time() + self::TOKEN_GUELTIG;

        return $bis . '.' . hash_hmac('sha256', "$attachmentId|$bis", $this->settings(false)['secret']);
    }

    public function pruefeDateiToken(string $attachmentId, string $token): bool
    {
        [$bis, $sig] = array_pad(explode('.', $token, 2), 2, '');
        $secret = $this->settings(false)['secret'];

        return $secret !== '' && (int) $bis >= time()
            && hash_equals(hash_hmac('sha256', "$attachmentId|$bis", $secret), $sig);
    }

    /**
     * @return array<string, string>
     */
    private function werte(Entity $p, Entity $absender, Entity $empfaenger, ?Entity $vorgang, string $betreff): array
    {
        $fmt = fn (?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
        $gericht = $p->get('betreuungsgerichtId') ? $this->entityManager->getEntityById('Account', $p->get('betreuungsgerichtId')) : null;

        if ($absender->getEntityType() === 'User') {
            // Betreuer/in: Briefkopf aus der Abrechnungsvorlage des Vorgangs „Rechtliche Betreuung“, sonst vom Benutzer.
            $rb = $this->entityManager->getRDBRepository('Case')
                ->where(['betreuterId' => $p->getId(), 'vorgangsart' => AbrechnungService::VORGANGSART])
                ->findOne();
            $av = $rb?->get('abrechnungsvorlageId')
                ? $this->entityManager->getEntityById(AbrechnungService::VORLAGE, $rb->get('abrechnungsvorlageId')) : null;
            $abs = fn (string $f, ?string $sonst = '') => (string) ($av?->get($f) ?: $sonst);
            $a = [
                'name' => $abs('absenderName', $absender->get('name')),
                'zusatz' => $abs('absenderZusatz'),
                'strasse' => $abs('absenderStrasse'),
                'plz' => $abs('absenderPlz'),
                'ort' => $abs('absenderOrt'),
                'telefon' => $abs('absenderTelefon', $absender->get('phoneNumber')),
                'email' => $abs('absenderEmail', $absender->get('emailAddress')),
            ];
        } else {
            [$quelle, $feld] = $absender->getEntityType() === 'Account'
                ? $this->organisation->anschriftQuelle($absender) : [$absender, 'address'];
            $a = [
                'name' => (string) $absender->get('name'),
                'zusatz' => '',
                'strasse' => (string) $quelle->get($feld . 'Street'),
                'plz' => (string) $quelle->get($feld . 'PostalCode'),
                'ort' => (string) $quelle->get($feld . 'City'),
                'telefon' => (string) $absender->get('phoneNumber'),
                'email' => (string) $absender->get('emailAddress'),
            ];
        }

        return [
            'datum' => date('d.m.Y'),
            'betreff' => $betreff,
            'absender.name' => $a['name'],
            'absender.zusatz' => $a['zusatz'],
            'absender.strasse' => $a['strasse'],
            'absender.plzOrt' => trim($a['plz'] . ' ' . $a['ort']),
            'absender.ort' => $a['ort'],
            'absender.telefon' => $a['telefon'],
            'absender.telefonZeile' => $a['telefon'] !== '' ? 'Tel. ' . $a['telefon'] : '',
            'absender.email' => $a['email'],
            'betreuter.name' => (string) $p->get('name'),
            'betreuter.vorname' => (string) $p->get('firstName'),
            'betreuter.nachname' => (string) $p->get('lastName'),
            'betreuter.geburtsdatum' => $fmt($p->get('geburtsdatum')),
            'betreuter.anschrift' => $this->anschrift($p),
            'betreuter.strasse' => (string) $p->get('addressStreet'),
            'betreuter.plzOrt' => trim($p->get('addressPostalCode') . ' ' . $p->get('addressCity')),
            'betreuter.aktenzeichen' => (string) $p->get('aktenzeichen'),
            'gericht.name' => (string) $gericht?->get('name'),
            'gericht.anschrift' => $gericht ? $this->anschrift($gericht) : '',
            'empfaenger.name' => (string) $empfaenger->get('name'),
            'empfaenger.anschrift' => $this->anschrift($empfaenger),
            'vorgang.name' => (string) $vorgang?->get('name'),
            'vorgang.vorgangsart' => (string) $vorgang?->get('vorgangsart'),
            'benutzer.name' => (string) $this->user->get('name'),
            'benutzer.email' => (string) $this->user->get('emailAddress'),
            'benutzer.telefon' => (string) $this->user->get('phoneNumber'),
        ];
    }

    private function anschrift(Entity $e): string
    {
        if ($e->getEntityType() === 'User') {
            return (string) $e->get('name');
        }

        // Ansprechpartner ohne eigene Anschrift: Institution, z. Hd. Name
        if ($e->getEntityType() === 'Contact' && $e->get('accountId') && !$e->get('addressStreet')) {
            $institution = $this->entityManager->getEntityById('Account', $e->get('accountId'));

            if ($institution) {
                // „z. Hd.“ unter Organisation bzw. Organisation + Einheit
                $zeilen = explode("\n", $this->anschrift($institution));
                array_splice($zeilen, $institution->get('uebergeordnetId') ? 2 : 1, 0, ['z. Hd. ' . $e->get('name')]);

                return implode("\n", $zeilen);
            }
        }

        [$quelle, $feld] = $e->getEntityType() === 'Account' ? $this->organisation->anschriftQuelle($e) : [$e, 'address'];
        $kopf = [(string) $e->get('name')];

        // Einheit: Organisation über der Einheit
        if ($e->getEntityType() === 'Account' && $e->get('uebergeordnetId')) {
            $org = $this->entityManager->getEntityById('Account', $e->get('uebergeordnetId'));
            $kopf = $org ? [(string) $org->get('name'), $this->organisation->einheitName($e)] : $kopf;
        }

        return implode("\n", array_filter(array_map('trim', [
            ...$kopf,
            (string) $quelle->get($feld . 'Street'),
            trim($quelle->get($feld . 'PostalCode') . ' ' . $quelle->get($feld . 'City')),
        ])));
    }

    /**
     * @throws Forbidden
     * @throws NotFound
     */
    private function lesbar(string $typ, string $id): Entity
    {
        $e = $id !== '' ? $this->entityManager->getEntityById($typ, $id) : null;

        if (!$e) {
            throw new NotFound();
        }

        if (!$this->acl->checkEntityRead($e)) {
            throw new Forbidden();
        }

        return $e;
    }

    /**
     * @throws Error
     */
    private function lade(string $url): string
    {
        if (!preg_match('#^https?://#', $url)) {
            throw new Error('ONLYOFFICE: ungültige Download-Adresse.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_FOLLOWLOCATION => false]);
        $inhalt = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($inhalt === false || $status !== 200 || $inhalt === '') {
            throw new Error("ONLYOFFICE: geänderte Datei nicht abrufbar (HTTP $status, " . curl_error($ch) . ').');
        }

        return $inhalt;
    }

    private function neuerKey(): string
    {
        return bin2hex(random_bytes(12));
    }

    /**
     * @return array{url: string, internalUrl: string, espoUrl: string, secret: string}
     * @throws Error
     */
    private function settings(bool $pflicht = true): array
    {
        $i = $this->entityManager->getEntityById('Integration', self::INTEGRATION);
        $s = [
            'url' => rtrim((string) $i?->get('ooUrl'), '/'),
            'internalUrl' => rtrim((string) $i?->get('ooInternalUrl'), '/'),
            'espoUrl' => rtrim((string) ($i?->get('ooEspoUrl') ?: $this->config->get('siteUrl')), '/'),
            'secret' => (string) $i?->get('ooSecret'),
        ];

        if ($pflicht && (!$i || !$i->get('enabled') || $s['url'] === '' || $s['secret'] === '')) {
            throw new Error('ONLYOFFICE ist nicht eingerichtet (Administration → Integrationen → ONLYOFFICE).');
        }

        return $s;
    }
}
