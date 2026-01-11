<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Contracts\RoadRepositoryInterface;
use Mebularts\TrAdres\Dto\Road;
use Mebularts\TrAdres\Support\Normalizer;

final class RemoteRoadRepository extends RemoteBaseRepository implements RoadRepositoryInterface
{
    /**
     * @return Road[]
     */
    public function byDistrictId(int $districtId): array
    {
        $rows = $this->fetchJson(sprintf('v1/yollar/by-ilce/%d.json', $districtId));
        $items = array_map([$this, 'mapRow'], $rows);
        usort($items, static fn (Road $a, Road $b) => strcmp($a->nameTitle ?? '', $b->nameTitle ?? ''));

        return $items;
    }

    private function mapRow(array $row): Road
    {
        $name = (string) ($row['ad'] ?? $row['name'] ?? '');
        $type = (string) ($row['tip'] ?? $row['bilesen'] ?? $row['type'] ?? '');
        $typeTitle = $type !== '' ? $type : null;

        return new Road(
            (int) $row['id'],
            (int) ($row['il_id'] ?? $row['city_id'] ?? 0),
            (int) ($row['ilce_id'] ?? $row['district_id'] ?? 0),
            (int) ($row['mahalle_id'] ?? $row['neighborhood_id'] ?? 0),
            $name,
            Normalizer::turkishUpper($name),
            $typeTitle,
            $typeTitle !== null ? Normalizer::turkishUpper($typeTitle) : null
        );
    }
}
