<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Contracts;

use Mebularts\TrAdres\Dto\Road;

interface RoadRepositoryInterface
{
    /**
     * @return Road[]
     */
    public function byDistrictId(int $districtId): array;
}
