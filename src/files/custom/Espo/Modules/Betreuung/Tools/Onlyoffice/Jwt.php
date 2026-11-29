<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Onlyoffice;

/**
 * JSON Web Token mit HS256, wie ihn ONLYOFFICE Docs für Editor-Konfiguration und Rückmeldungen verwendet.
 */
class Jwt
{
    /**
     * @param array<string, mixed> $payload
     */
    public function encode(array $payload, string $secret): string
    {
        $kopf = $this->b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $inhalt = $this->b64(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return "$kopf.$inhalt." . $this->b64(hash_hmac('sha256', "$kopf.$inhalt", $secret, true));
    }

    /**
     * @return ?array<string, mixed> null, wenn Signatur oder Format nicht stimmen
     */
    public function decode(string $token, string $secret): ?array
    {
        $teile = explode('.', $token);

        if (count($teile) !== 3 || $secret === '') {
            return null;
        }

        [$kopf, $inhalt, $signatur] = $teile;
        $header = json_decode($this->unb64($kopf), true);

        if (($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $erwartet = $this->b64(hash_hmac('sha256', "$kopf.$inhalt", $secret, true));

        if (!hash_equals($erwartet, $signatur)) {
            return null;
        }

        $daten = json_decode($this->unb64($inhalt), true);

        if (!is_array($daten) || (isset($daten['exp']) && $daten['exp'] < time())) {
            return null;
        }

        return $daten;
    }

    private function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'));
    }
}
