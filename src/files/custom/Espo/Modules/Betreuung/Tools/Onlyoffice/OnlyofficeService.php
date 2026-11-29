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
        $this->entityManager->saveEntity($doc, $userId && $this->entityManager->getEntityById('User', $userId)
            ? ['modifiedById' => $userId] : []);
    }

    /**
     * Für das Formular „Brief schreiben“: Vorlagen und mögliche Empfänger einer Person.
     *
     * @throws Forbidden
     * @throws NotFound
     */
    public function briefOptionen(string $betreuterId): stdClass
    {
        $p = $this->lesbar('Betreuter', $betreuterId);
        $empfaenger = [['typ' => 'Betreuter', 'id' => $p->getId(), 'name' => 'Betreute Person: ' . $p->get('name')]];

        $gericht = $p->get('betreuungsgerichtId') ? $this->entityManager->getEntityById('Account', $p->get('betreuungsgerichtId')) : null;

        if ($gericht && $this->acl->checkEntityRead($gericht)) {
            $empfaenger[] = ['typ' => 'Account', 'id' => $gericht->getId(), 'name' => 'Gericht: ' . $gericht->get('name')];
        }

        foreach (['institutionen' => ['Account', 'Institution'], 'kontakte' => ['Contact', 'Kontakt']] as $link => [$typ, $label]) {
            foreach ($this->entityManager->getRDBRepository('Betreuter')->getRelation($p, $link)->find() as $e) {
                if ($this->acl->checkEntityRead($e)) {
                    $empfaenger[] = ['typ' => $typ, 'id' => $e->getId(), 'name' => "$label: " . $e->get('name')];
                }
            }
        }

        $vorlagen = [];

        foreach ($this->entityManager->getRDBRepository(self::VORLAGE)->where(['aktiv' => true])->order('name')->find() as $v) {
            $vorlagen[] = ['id' => $v->getId(), 'name' => $v->get('name')];
        }

        return (object) ['empfaenger' => array_values(array_unique($empfaenger, SORT_REGULAR)), 'vorlagen' => $vorlagen];
    }

    /**
     * Neuen Brief aus einer Vorlage erzeugen und als Dokument der betreuten Person ablegen.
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
        $vorlage = $this->lesbar(self::VORLAGE, (string) ($data->vorlageId ?? ''));
        $datei = $vorlage->get('dateiId') ? $this->entityManager->getEntityById('Attachment', $vorlage->get('dateiId')) : null;

        if (!$datei || strtolower(pathinfo((string) $datei->get('name'), PATHINFO_EXTENSION)) !== 'docx') {
            throw new BadRequest('Die Briefvorlage braucht eine Word-Datei (.docx).');
        }

        $typ = (string) ($data->empfaengerTyp ?? '');

        if (!in_array($typ, ['Betreuter', 'Account', 'Contact'], true)) {
            throw new BadRequest('Bitte einen Empfänger wählen.');
        }

        $empfaenger = $this->lesbar($typ, (string) ($data->empfaengerId ?? ''));
        $vorgang = !empty($data->vorgangId) ? $this->lesbar('Case', (string) $data->vorgangId) : null;
        $betreff = trim((string) ($data->betreff ?? ''));

        $docx = $this->merge->merge(
            $this->entityManager->getRDBRepository('Attachment')->getContents($datei),
            $this->werte($p, $empfaenger, $vorgang, $betreff)
        );

        $name = mb_substr(($betreff !== '' ? $betreff : $vorlage->get('name')) . ' – ' . $empfaenger->get('name')
            . ' – ' . date('d.m.Y'), 0, 200);

        $att = $this->entityManager->createEntity('Attachment', [
            'name' => preg_replace('/[\/\\\\:*?"<>|]+/', '-', $name) . '.docx',
            'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'role' => 'Attachment',
            'relatedType' => 'Document',
            'field' => 'file',
            'contents' => $docx,
        ]);

        $doc = $this->entityManager->createEntity('Document', [
            'name' => $name,
            'fileId' => $att->getId(),
            'status' => 'Active',
            'assignedUserId' => $this->user->getId(),
            'teamsIds' => $p->getLinkMultipleIdList('teams'),
            'description' => $vorgang ? 'Vorgang: ' . $vorgang->get('name') : null,
        ]);

        $att->set('relatedId', $doc->getId());
        $this->entityManager->saveEntity($att);
        $this->entityManager->getRDBRepository('Document')->getRelation($doc, 'betreute')->relate($p);

        return $doc;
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
    private function werte(Entity $p, Entity $empfaenger, ?Entity $vorgang, string $betreff): array
    {
        // Absender: aus der Abrechnungsvorlage des Vorgangs „Rechtliche Betreuung“, sonst vom Benutzer.
        $rb = $this->entityManager->getRDBRepository('Case')
            ->where(['betreuterId' => $p->getId(), 'vorgangsart' => AbrechnungService::VORGANGSART])
            ->findOne();
        $av = $rb?->get('abrechnungsvorlageId')
            ? $this->entityManager->getEntityById(AbrechnungService::VORLAGE, $rb->get('abrechnungsvorlageId')) : null;
        $abs = fn (string $f, ?string $sonst = '') => (string) ($av?->get($f) ?: $sonst);

        $gericht = $p->get('betreuungsgerichtId') ? $this->entityManager->getEntityById('Account', $p->get('betreuungsgerichtId')) : null;
        $fmt = fn (?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
        $telefon = $abs('absenderTelefon', $this->user->get('phoneNumber'));

        return [
            'datum' => date('d.m.Y'),
            'betreff' => $betreff,
            'absender.name' => $abs('absenderName', $this->user->get('name')),
            'absender.zusatz' => $abs('absenderZusatz'),
            'absender.strasse' => $abs('absenderStrasse'),
            'absender.plzOrt' => trim($abs('absenderPlz') . ' ' . $abs('absenderOrt')),
            'absender.ort' => $abs('absenderOrt'),
            'absender.telefon' => $telefon,
            'absender.telefonZeile' => $telefon !== '' ? "Tel. $telefon" : '',
            'absender.email' => $abs('absenderEmail', $this->user->get('emailAddress')),
            'betreuter.name' => (string) $p->get('name'),
            'betreuter.vorname' => (string) $p->get('firstName'),
            'betreuter.nachname' => (string) $p->get('lastName'),
            'betreuter.geburtsdatum' => $fmt($p->get('geburtsdatum')),
            'betreuter.anschrift' => $this->anschrift($p),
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
        $feld = $e->getEntityType() === 'Account' ? 'billingAddress' : 'address';

        return implode("\n", array_filter(array_map('trim', [
            (string) $e->get('name'),
            (string) $e->get($feld . 'Street'),
            trim($e->get($feld . 'PostalCode') . ' ' . $e->get($feld . 'City')),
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
