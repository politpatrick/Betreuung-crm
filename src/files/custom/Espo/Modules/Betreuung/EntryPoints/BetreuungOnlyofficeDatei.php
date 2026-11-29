<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\EntryPoints;

use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\EntryPoint\EntryPoint;
use Espo\Core\EntryPoint\Traits\NoAuth;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Modules\Betreuung\Tools\Onlyoffice\OnlyofficeService;
use Espo\ORM\EntityManager;

/**
 * Liefert dem ONLYOFFICE Document Server die Datei eines Dokuments. Ohne Anmeldung, aber nur mit
 * befristetem Token, das EspoCRM beim Öffnen des Editors ausstellt.
 * ?entryPoint=betreuungOnlyofficeDatei&id=<attachmentId>&t=<token>
 */
class BetreuungOnlyofficeDatei implements EntryPoint
{
    use NoAuth;

    public function __construct(
        private OnlyofficeService $service,
        private EntityManager $entityManager,
    ) {}

    public function run(Request $request, Response $response): void
    {
        $id = (string) $request->getQueryParam('id');

        if (!$this->service->pruefeDateiToken($id, (string) $request->getQueryParam('t'))) {
            throw new Forbidden();
        }

        $att = $this->entityManager->getEntityById('Attachment', $id);

        if (!$att) {
            throw new NotFound();
        }

        $response
            ->setHeader('Content-Type', $att->get('type') ?: 'application/octet-stream')
            ->setHeader('Cache-Control', 'no-store')
            ->writeBody($this->entityManager->getRDBRepository('Attachment')->getContents($att));
    }
}
