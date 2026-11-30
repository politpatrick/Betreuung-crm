<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Hooks\Document;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Core\Utils\Log;
use Espo\Modules\Betreuung\Tools\Paperless\DokumentArchiv;
use Espo\ORM\Entity;
use Espo\ORM\Repository\Option\SaveOptions;
use Throwable;

/**
 * Nach einer ONLYOFFICE-Sitzung mit Änderungen: Liegt das Dokument schon in paperless, die neue Datei
 * dort als neue Fassung ablegen. Schlägt das fehl, bleibt „In paperless ablegen“ am Dokument sichtbar.
 */
class PaperlessFassung implements AfterSave
{
    public function __construct(
        private DokumentArchiv $archiv,
        private Log $log,
    ) {}

    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        $bearbeiter = $options->get('betreuungNeueFassung');

        if (!$bearbeiter || !$entity->get('paperlessId') || $entity->get('fileId') === $entity->get('paperlessDateiId')) {
            return;
        }

        try {
            $this->archiv->neueFassung($entity, is_string($bearbeiter) ? $bearbeiter : null);
        } catch (Throwable $e) {
            $this->log->warning('Betreuung: neue Fassung für paperless-Dokument ' . $entity->get('paperlessId')
                . ' nicht abgelegt: ' . $e->getMessage());
        }
    }
}
