<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Dto;

final class Neighborhood
{
    public function __construct(
        public int $id,
        public int $cityId,
        public int $districtId,
        public ?string $nameTitle,
        public ?string $nameUpper
    ) {
    }
}
