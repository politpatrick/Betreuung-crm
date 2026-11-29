<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Onlyoffice;

use RuntimeException;
use ZipArchive;

/**
 * Setzt Platzhalter wie {{betreuter.name}} in eine Word-Datei (.docx) ein – im Text, in Kopf- und Fußzeilen.
 *
 * Word zerlegt Text beim Bearbeiten oft in mehrere „Runs“, sodass ein Platzhalter im XML z. B. als
 * „{{betreu“ + „ter.name}}“ in zwei Elementen steht. Deshalb werden XML-Tags innerhalb eines Platzhalters
 * zuerst entfernt (der Text landet im ersten Run), dann ersetzt. Zeilenumbrüche im Wert werden zu <w:br/>.
 * Unbekannte Platzhalter bleiben stehen, damit sie im Dokument auffallen.
 */
class DocxMerge
{
    private const TEILE = '#^word/(document|header\d*|footer\d*)\.xml$#';
    private const PLATZHALTER = '/\{(?:<[^>]+>)*\{((?:[^{}<]|<[^>]+>)*?)\}(?:<[^>]+>)*\}/u';

    /**
     * @param array<string, scalar|null> $werte
     */
    public function merge(string $docx, array $werte): string
    {
        $datei = tempnam(sys_get_temp_dir(), 'bt-docx');
        file_put_contents($datei, $docx);

        $zip = new ZipArchive();

        if ($zip->open($datei) !== true) {
            @unlink($datei);
            throw new RuntimeException('Die Vorlage ist keine gültige Word-Datei (.docx).');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            if (preg_match(self::TEILE, $name)) {
                $zip->addFromString($name, $this->ersetze((string) $zip->getFromIndex($i), $werte));
            }
        }

        $zip->close();
        $ergebnis = (string) file_get_contents($datei);
        @unlink($datei);

        return $ergebnis;
    }

    /**
     * @param array<string, scalar|null> $werte
     */
    public function ersetze(string $xml, array $werte): string
    {
        return (string) preg_replace_callback(self::PLATZHALTER, function (array $m) use ($werte) {
            $schluessel = trim(strip_tags($m[1]));

            if (!array_key_exists($schluessel, $werte)) {
                return '{{' . $schluessel . '}}';
            }

            $text = htmlspecialchars((string) $werte[$schluessel], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            return str_replace("\n", '</w:t><w:br/><w:t xml:space="preserve">', $text);
        }, $xml);
    }
}
