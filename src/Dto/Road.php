<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Dto;

final class Road
{
    public function __construct(
        public int $id,
        public int $cityId,
        public int $districtId,
        public int $neighborhoodId,
        public ?string $nameTitle,
        public ?string $nameUpper,
        public ?string $typeTitle = null,
        public ?string $typeUpper = null
    ) {
    }
}
