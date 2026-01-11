<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Support;

final class Normalizer
{
    private const MAP = [
        'İ' => 'I',
        'I' => 'I',
        'ı' => 'I',
        'Ş' => 'S',
        'ş' => 'S',
        'Ğ' => 'G',
        'ğ' => 'G',
        'Ü' => 'U',
        'ü' => 'U',
        'Ö' => 'O',
        'ö' => 'O',
        'Ç' => 'C',
        'ç' => 'C',
    ];

    public static function turkishUpper(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $upper = mb_strtoupper($value, 'UTF-8');
        return strtr($upper, self::MAP);
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $upper = mb_strtoupper(trim($value), 'UTF-8');
        $translated = strtr($upper, self::MAP);
        return preg_replace('/\\s+/', ' ', $translated) ?: $translated;
    }

    public static function pickCase(?string $title, ?string $upper, string $case): ?string
    {
        if ($case === 'upper') {
            return $upper ?? self::turkishUpper($title);
        }

        return $title ?? $upper;
    }
}
