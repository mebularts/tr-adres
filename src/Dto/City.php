<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Dto;

final class City
{
    public function __construct(
        public int $id,
        public ?string $nameTitle,
        public ?string $nameUpper,
        public ?int $plate = null
    ) {
    }
}
