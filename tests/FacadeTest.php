<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Tests;

use Mebularts\TrAdres\Contracts\CityRepositoryInterface;
use Mebularts\TrAdres\Contracts\DistrictRepositoryInterface;
use Mebularts\TrAdres\Contracts\NeighborhoodRepositoryInterface;
use Mebularts\TrAdres\Contracts\RoadRepositoryInterface;
use Mebularts\TrAdres\Dto\City;
use Mebularts\TrAdres\Dto\District;
use Mebularts\TrAdres\Dto\Neighborhood;
use Mebularts\TrAdres\Dto\Road;
use Mebularts\TrAdres\TrAdres;
use PHPUnit\Framework\TestCase;

final class FacadeTest extends TestCase
{
    public function testCaseConversionAndFiltering(): void
    {
        $cityRepo = new class implements CityRepositoryInterface {
            public function all(): array
            {
                return [new City(34, 'İstanbul', 'ISTANBUL', 34)];
            }
            public function findById(int $id): ?City
            {
                return null;
            }
        };

        $districtRepo = new class implements DistrictRepositoryInterface {
            public function byCityId(int $cityId): array
            {
                return [new District(3401, 34, 'Beşiktaş', 'BESIKTAS')];
            }
        };

        $neighborhoodRepo = new class implements NeighborhoodRepositoryInterface {
            public function byDistrictId(int $districtId): array
            {
                return [new Neighborhood(340101, 34, 3401, 'Etiler', 'ETILER')];
            }
        };

        $roadRepo = new class implements RoadRepositoryInterface {
            public function byDistrictId(int $districtId): array
            {
                return [
                    new Road(1, 34, 3401, 340101, 'Nispetiye Caddesi', 'NISPETIYE CADDESI', 'Cadde', 'CADDE'),
                    new Road(2, 34, 3401, 999999, 'Barbaros Bulvarı', 'BARBAROS BULVARI', 'Bulvar', 'BULVAR'),
                ];
            }
        };

        $tr = TrAdres::withRepositories($cityRepo, $districtRepo, $neighborhoodRepo, $roadRepo);

        $illerUpper = $tr->iller('upper');
        self::assertSame('ISTANBUL', $illerUpper[0]['ad']);

        $yollar = $tr->yollarByIlce(3401, 340101, 'title');
        self::assertCount(1, $yollar);
        self::assertSame(1, $yollar[0]['id']);
        self::assertSame('Cadde', $yollar[0]['tip']);
    }
}
