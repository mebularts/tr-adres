<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Contracts\CityRepositoryInterface;
use Mebularts\TrAdres\Dto\City;
use Mebularts\TrAdres\Support\Normalizer;

final class RemoteCityRepository extends RemoteBaseRepository implements CityRepositoryInterface
{
    /**
     * @return City[]
     */
    public function all(): array
    {
        $rows = $this->fetchJson('v1/iller.json');
        $items = array_map([$this, 'mapRow'], $rows);
        usort($items, static fn (City $a, City $b) => strcmp($a->nameTitle ?? '', $b->nameTitle ?? ''));

        return $items;
    }

    public function findById(int $id): ?City
    {
        foreach ($this->all() as $city) {
            if ($city->id === $id) {
                return $city;
            }
        }

        return null;
    }

    private function mapRow(array $row): City
    {
        $name = (string) ($row['ad'] ?? $row['name'] ?? '');
        return new City(
            (int) $row['id'],
            $name,
            Normalizer::turkishUpper($name),
            isset($row['plaka']) ? (int) $row['plaka'] : null
        );
    }
}
