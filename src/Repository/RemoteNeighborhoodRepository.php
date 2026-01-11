<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Contracts\NeighborhoodRepositoryInterface;
use Mebularts\TrAdres\Dto\Neighborhood;
use Mebularts\TrAdres\Support\Normalizer;

final class RemoteNeighborhoodRepository extends RemoteBaseRepository implements NeighborhoodRepositoryInterface
{
    /**
     * @return Neighborhood[]
     */
    public function byDistrictId(int $districtId): array
    {
        $rows = $this->fetchJson(sprintf('v1/mahalleler/by-ilce/%d.json', $districtId));
        $items = array_map([$this, 'mapRow'], $rows);
        usort($items, static fn (Neighborhood $a, Neighborhood $b) => strcmp($a->nameTitle ?? '', $b->nameTitle ?? ''));

        return $items;
    }

    private function mapRow(array $row): Neighborhood
    {
        $name = (string) ($row['ad'] ?? $row['name'] ?? '');
        return new Neighborhood(
            (int) $row['id'],
            (int) ($row['il_id'] ?? $row['city_id'] ?? 0),
            (int) ($row['ilce_id'] ?? $row['district_id'] ?? 0),
            $name,
            Normalizer::turkishUpper($name)
        );
    }
}
