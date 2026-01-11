<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Contracts;

use Mebularts\TrAdres\Dto\District;

interface DistrictRepositoryInterface
{
    /**
     * @return District[]
     */
    public function byCityId(int $cityId): array;
}
