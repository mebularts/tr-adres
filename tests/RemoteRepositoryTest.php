<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Tests;

use Mebularts\TrAdres\Repository\RemoteCityRepository;
use Mebularts\TrAdres\Support\FileCache;
use Mebularts\TrAdres\Support\HttpClient;
use PHPUnit\Framework\TestCase;

final class RemoteRepositoryTest extends TestCase
{
    public function testCacheHitSkipsHttp(): void
    {
        $http = new class extends HttpClient {
            public int $calls = 0;
            public function get(string $url): string
            {
                $this->calls++;
                return '[{"id":34,"ad":"İstanbul"}]';
            }
        };

        $cache = new FileCache(sys_get_temp_dir() . '/tr-adres-test-' . uniqid('', true));

        $repo = new RemoteCityRepository('https://example.test', $http, $cache);
        $repo->all();
        $repo->all();

        self::assertSame(1, $http->calls, 'İkinci çağrıda cache kullanılmalıydı.');
    }

    public function testCorruptCacheRefetches(): void
    {
        $http = new class extends HttpClient {
            public int $calls = 0;
            public function get(string $url): string
            {
                $this->calls++;
                return '[{"id":6,"ad":"Ankara"}]';
            }
        };

        $cache = new FileCache(sys_get_temp_dir() . '/tr-adres-test-' . uniqid('', true));
        $cache->put('https://example.test/v1/iller.json', '{bozuk-json}');

        $repo = new RemoteCityRepository('https://example.test', $http, $cache);
        $cities = $repo->all();

        self::assertSame(1, $http->calls);
        self::assertSame(6, $cities[0]->id);
    }
}
