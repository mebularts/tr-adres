<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Tests;

use Mebularts\TrAdres\Support\Normalizer;
use PHPUnit\Framework\TestCase;

final class NormalizerTest extends TestCase
{
    public function testTurkishUpper(): void
    {
        self::assertSame('ISTANBUL', Normalizer::turkishUpper('İstanbul'));
        self::assertSame('SILE', Normalizer::turkishUpper('Şile'));
        self::assertSame('CAGLAYAN', Normalizer::turkishUpper('Çağlayan'));
    }

    public function testNormalizeCollapsesWhitespace(): void
    {
        self::assertSame('ANKARA', Normalizer::normalize(" Ankara\t \n"));
        self::assertSame('GOZTEPE MAH.', Normalizer::normalize("Göztepe   Mah."));
    }
}
