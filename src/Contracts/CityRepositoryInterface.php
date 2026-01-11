<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Contracts;

use Mebularts\TrAdres\Dto\City;

interface CityRepositoryInterface
{
    /**
     * @return City[]
     */
    public function all(): array;

    public function findById(int $id): ?City;
}
