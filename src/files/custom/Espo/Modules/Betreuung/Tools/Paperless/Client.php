<?php
/*
 * Betreuung – EspoCRM-Erweiterung für die rechtliche Betreuung
 * Copyright (c) 2026 Patrick
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Espo\Modules\Betreuung\Tools\Paperless;

use Espo\Core\Exceptions\Error;
use Espo\ORM\EntityManager;

/**
 * Minimal client for the paperless-ngx REST API (API version 10).
 * Connection data comes from Administration → Integrations → paperless-ngx.
 */
class Client
{
    private const API_VERSION = '10';
    private const TIMEOUT = 30;

    public function __construct(private EntityManager $entityManager) {}

    public function isEnabled(): bool
    {
        $integration = $this->entityManager->getEntityById('Integration', 'Paperless');

        return $integration && $integration->get('enabled') && $integration->get('url') && $integration->get('token');
    }

    /**
     * URL people use in the browser (links "In paperless öffnen").
     */
    public function getPublicUrl(): string
    {
        $integration = $this->entityManager->getEntityById('Integration', 'Paperless');
        $url = $integration?->get('publicUrl') ?: $integration?->get('url') ?: '';

        return rtrim((string) $url, '/');
    }

    /**
     * @param array<string, scalar|null> $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     * @throws Error
     */
    public function json(string $method, string $path, array $query = [], ?array $body = null): array
    {
        [$status, , $raw] = $this->send($method, $path, $query, $body);

        if ($status === 204 || $raw === '') {
            return [];
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            throw new Error("paperless-ngx: unerwartete Antwort von $path.");
        }

        return $data;
    }

    /**
     * Fetch every page of a list endpoint.
     *
     * @param array<string, scalar|null> $query
     * @return array<int, array<string, mixed>>
     * @throws Error
     */
    public function all(string $path, array $query = []): array
    {
        $list = [];
        $query['page_size'] = 100;
        $query['page'] = 1;

        do {
            $data = $this->json('GET', $path, $query);
            $list = array_merge($list, $data['results'] ?? []);
            $query['page']++;
        } while (!empty($data['next']) && $query['page'] < 100);

        return $list;
    }

    /**
     * @return array{string, string} [contentType, body]
     * @throws Error
     */
    public function binary(string $path): array
    {
        [, $contentType, $raw] = $this->send('GET', $path);

        return [$contentType, $raw];
    }

    /**
     * @param array<string, scalar|null> $query
     * @param array<string, mixed>|null $body
     * @return array{int, string, string}
     * @throws Error
     */
    private function send(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $integration = $this->entityManager->getEntityById('Integration', 'Paperless');

        if (!$integration || !$integration->get('enabled')) {
            throw new Error('paperless-ngx ist nicht verbunden (Administration → Integrationen → paperless-ngx).');
        }

        $url = rtrim((string) $integration->get('url'), '/') . '/api/' . ltrim($path, '/');

        if ($query) {
            $url .= '?' . http_build_query($query);
        }

        $headers = [
            'Accept: application/json; version=' . self::API_VERSION,
            'Authorization: Token ' . $integration->get('token'),
        ];

        $ch = curl_init($url);

        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);

        if ($raw === false) {
            throw new Error("paperless-ngx ist nicht erreichbar ($error). Läuft der Dienst?");
        }

        if ($status === 401 || $status === 403) {
            throw new Error('paperless-ngx lehnt den Zugriff ab. API-Token in den Integrationen prüfen.');
        }

        if ($status === 404) {
            throw new Error("paperless-ngx: nicht gefunden ($path). Wurde das Dokument dort gelöscht?");
        }

        if ($status >= 400) {
            throw new Error("paperless-ngx meldet Fehler $status bei $path: " . mb_substr((string) $raw, 0, 300));
        }

        return [$status, $contentType, (string) $raw];
    }
}
