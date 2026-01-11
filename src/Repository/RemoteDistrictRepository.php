<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Repository;

use Mebularts\TrAdres\Contracts\DistrictRepositoryInterface;
use Mebularts\TrAdres\Dto\District;
use Mebularts\TrAdres\Support\Normalizer;

final class RemoteDistrictRepository extends RemoteBaseRepository implements DistrictRepositoryInterface
{
    /**
     * @return District[]
     */
    public function byCityId(int $cityId): array
    {
        $rows = $this->fetchJson(sprintf('v1/ilceler/by-il/%d.json', $cityId));
        $items = array_map([$this, 'mapRow'], $rows);
        usort($items, static fn (District $a, District $b) => strcmp($a->nameTitle ?? '', $b->nameTitle ?? ''));

        return $items;
    }

    private function mapRow(array $row): District
    {
        $name = (string) ($row['ad'] ?? $row['name'] ?? '');
        return new District(
            (int) $row['id'],
            (int) ($row['il_id'] ?? $row['city_id'] ?? 0),
            $name,
            Normalizer::turkishUpper($name)
        );
    }
}
