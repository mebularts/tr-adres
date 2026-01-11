<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Support;

final class FileCache
{
    private string $directory;
    private int $ttlSeconds;

    public function __construct(?string $directory = null, ?int $ttlDays = null)
    {
        $dirFromEnv = getenv('TR_ADRES_CACHE_DIR') ?: '';
        $ttlFromEnv = getenv('TR_ADRES_CACHE_TTL_DAYS');

        $this->directory = $directory
            ?? ($dirFromEnv !== '' ? $dirFromEnv : rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tr-adres-cache');

        $ttl = $ttlDays ?? ($ttlFromEnv !== false ? (int) $ttlFromEnv : 30);
        $this->ttlSeconds = max(0, $ttl) * 86400;

        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0777, true);
        }
    }

    public function get(string $key): ?string
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return null;
        }

        $mtime = @filemtime($path);
        if ($mtime !== false && $this->ttlSeconds > 0 && (time() - $mtime) > $this->ttlSeconds) {
            $this->forget($key);
            return null;
        }

        $content = @file_get_contents($path);
        return $content === false ? null : $content;
    }

    public function put(string $key, string $content): void
    {
        $path = $this->path($key);
        @mkdir(dirname($path), 0777, true);
        @file_put_contents($path, $content);
    }

    public function forget(string $key): void
    {
        $path = $this->path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function clear(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }

        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*') as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function path(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . sha1($key) . '.cache';
    }
}
