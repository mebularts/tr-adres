<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Exception\TrAdresException;
use Mebularts\TrAdres\Support\FileCache;
use Mebularts\TrAdres\Support\HttpClient;

abstract class RemoteBaseRepository
{
    protected string $baseUrl;
    protected HttpClient $http;
    protected FileCache $cache;

    public function __construct(?string $baseUrl = null, ?HttpClient $httpClient = null, ?FileCache $cache = null)
    {
        $defaultBase = getenv('TR_ADRES_BASE_URL') ?: 'https://mebularts.github.io/tr-adres-api';
        $this->baseUrl = rtrim($baseUrl ?? $defaultBase, '/');
        $this->http = $httpClient ?? new HttpClient();
        $this->cache = $cache ?? new FileCache();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchJson(string $path): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $cacheKey = $url;

        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            $decoded = json_decode($cached, true);
            if (is_array($decoded)) {
                return $decoded;
            }

            $this->cache->forget($cacheKey);
        }

        $body = $this->http->get($url);
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new TrAdresException('Gecersiz JSON yaniti: ' . $url);
        }

        $this->cache->put($cacheKey, $body);
        return $decoded;
    }
}
