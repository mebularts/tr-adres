<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Dto;

final class District
{
    public function __construct(
        public int $id,
        public int $cityId,
        public ?string $nameTitle,
        public ?string $nameUpper
    ) {
    }
}
