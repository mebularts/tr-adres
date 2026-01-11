<?php

declare(strict_types=1);

namespace Mebularts\TrAdres;

use Mebularts\TrAdres\Contracts\CityRepositoryInterface;
use Mebularts\TrAdres\Contracts\DistrictRepositoryInterface;
use Mebularts\TrAdres\Contracts\NeighborhoodRepositoryInterface;
use Mebularts\TrAdres\Contracts\RoadRepositoryInterface;
use Mebularts\TrAdres\Dto\City;
use Mebularts\TrAdres\Dto\District;
use Mebularts\TrAdres\Dto\Neighborhood;
use Mebularts\TrAdres\Dto\Road;
use Mebularts\TrAdres\Exception\TrAdresException;
use Mebularts\TrAdres\Repository\LocalCityRepository;
use Mebularts\TrAdres\Repository\LocalDistrictRepository;
use Mebularts\TrAdres\Repository\LocalNeighborhoodRepository;
use Mebularts\TrAdres\Repository\LocalRoadRepository;
use Mebularts\TrAdres\Repository\RemoteCityRepository;
use Mebularts\TrAdres\Repository\RemoteDistrictRepository;
use Mebularts\TrAdres\Repository\RemoteNeighborhoodRepository;
use Mebularts\TrAdres\Repository\RemoteRoadRepository;
use Mebularts\TrAdres\Support\FileCache;
use Mebularts\TrAdres\Support\HttpClient;
use Mebularts\TrAdres\Support\Normalizer;

final class TrAdres
{
    public const DEFAULT_BASE_URL = 'https://mebularts.github.io/tr-adres-api';

    private function __construct(
        private CityRepositoryInterface $cityRepo,
        private DistrictRepositoryInterface $districtRepo,
        private NeighborhoodRepositoryInterface $neighborhoodRepo,
        private RoadRepositoryInterface $roadRepo
    ) {
    }

    public static function remote(
        ?string $baseUrl = null,
        ?HttpClient $httpClient = null,
        ?FileCache $cache = null
    ): self {
        $url = $baseUrl ?? (getenv('TR_ADRES_BASE_URL') ?: self::DEFAULT_BASE_URL);
        $cache ??= new FileCache();
        $httpClient ??= new HttpClient();

        return new self(
            new RemoteCityRepository($url, $httpClient, $cache),
            new RemoteDistrictRepository($url, $httpClient, $cache),
            new RemoteNeighborhoodRepository($url, $httpClient, $cache),
            new RemoteRoadRepository($url, $httpClient, $cache)
        );
    }

    public static function local(string $dataDir, ?FileCache $cache = null): self
    {
        $cache ??= new FileCache();

        return new self(
            new LocalCityRepository($dataDir, $cache),
            new LocalDistrictRepository($dataDir, $cache),
            new LocalNeighborhoodRepository($dataDir, $cache),
            new LocalRoadRepository($dataDir, $cache)
        );
    }

    public static function auto(?HttpClient $httpClient = null, ?FileCache $cache = null): self
    {
        return self::remote(null, $httpClient, $cache);
    }

    /**
     * @internal Test/advanced usage
     */
    public static function withRepositories(
        CityRepositoryInterface $cityRepo,
        DistrictRepositoryInterface $districtRepo,
        NeighborhoodRepositoryInterface $neighborhoodRepo,
        RoadRepositoryInterface $roadRepo
    ): self {
        return new self($cityRepo, $districtRepo, $neighborhoodRepo, $roadRepo);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function iller(string $case = 'title'): array
    {
        $this->assertCase($case);
        $items = $this->cityRepo->all();

        return array_map(fn (City $city) => [
            'id' => $city->id,
            'ad' => $this->pickCase($city->nameTitle, $city->nameUpper, $case),
            'plaka' => $city->plate,
        ], $items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ilceler(int $ilId, string $case = 'title'): array
    {
        $this->assertCase($case);
        $items = $this->districtRepo->byCityId($ilId);

        return array_map(fn (District $d) => [
            'id' => $d->id,
            'il_id' => $d->cityId,
            'ad' => $this->pickCase($d->nameTitle, $d->nameUpper, $case),
        ], $items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function mahalleler(int $ilceId, string $case = 'title'): array
    {
        $this->assertCase($case);
        $items = $this->neighborhoodRepo->byDistrictId($ilceId);

        return array_map(fn (Neighborhood $n) => [
            'id' => $n->id,
            'il_id' => $n->cityId,
            'ilce_id' => $n->districtId,
            'ad' => $this->pickCase($n->nameTitle, $n->nameUpper, $case),
        ], $items);
    }

    /**
     * Yol = cadde/sokak/bulvar üst başlığıdır.
     *
     * @return array<int, array<string, mixed>>
     */
    public function yollarByIlce(int $ilceId, ?int $mahalleId = null, string $case = 'title'): array
    {
        $this->assertCase($case);
        $items = $this->roadRepo->byDistrictId($ilceId);

        if ($mahalleId !== null) {
            $items = array_values(array_filter(
                $items,
                static fn (Road $r) => $r->neighborhoodId === $mahalleId
            ));
        }

        return array_map(fn (Road $r) => [
            'id' => $r->id,
            'il_id' => $r->cityId,
            'ilce_id' => $r->districtId,
            'mahalle_id' => $r->neighborhoodId,
            'ad' => $this->pickCase($r->nameTitle, $r->nameUpper, $case),
            'tip' => $this->pickCase($r->typeTitle, $r->typeUpper, $case),
        ], $items);
    }

    private function pickCase(?string $title, ?string $upper, string $case): ?string
    {
        return Normalizer::pickCase($title, $upper, $case);
    }

    private function assertCase(string $case): void
    {
        if (!in_array($case, ['title', 'upper'], true)) {
            throw new TrAdresException('case sadece title|upper olabilir.');
        }
    }
}
