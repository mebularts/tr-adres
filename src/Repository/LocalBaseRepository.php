<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Exception\TrAdresException;
use Mebularts\TrAdres\Support\FileCache;

abstract class LocalBaseRepository
{
    protected string $dataDir;
    protected FileCache $cache;

    public function __construct(string $dataDir, ?FileCache $cache = null)
    {
        $this->dataDir = rtrim($dataDir, DIRECTORY_SEPARATOR);
        $this->cache = $cache ?? new FileCache();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchJson(string $path): array
    {
        $full = $this->dataDir . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
        $cacheKey = $full;

        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            $decoded = json_decode($cached, true);
            if (is_array($decoded)) {
                return $decoded;
            }

            $this->cache->forget($cacheKey);
        }

        if (!is_file($full)) {
            throw new TrAdresException('Yerel JSON bulunamadi: ' . $full);
        }

        $content = @file_get_contents($full);
        if ($content === false) {
            throw new TrAdresException('Yerel JSON okunamadi: ' . $full);
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            $this->cache->forget($cacheKey);
            throw new TrAdresException('Yerel JSON gecersiz: ' . $full);
        }

        $this->cache->put($cacheKey, $content);
        return $decoded;
    }
}
