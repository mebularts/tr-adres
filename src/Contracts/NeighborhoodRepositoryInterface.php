<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Contracts;

use Mebularts\TrAdres\Dto\Neighborhood;

interface NeighborhoodRepositoryInterface
{
    /**
     * @return Neighborhood[]
     */
    public function byDistrictId(int $districtId): array;
}
