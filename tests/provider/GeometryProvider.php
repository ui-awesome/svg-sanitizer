<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use Closure;
use uiawesome\svg\sanitizer\Geometry;

/**
 * Data provider for {@see \uiawesome\svg\sanitizer\tests\GeometryTest} test cases.
 */
final class GeometryProvider
{
    /**
     * @return array<string, array{Closure(): bool, int}>
     */
    public static function exactNumbers(): array
    {
        return [
            'exponent' => [
                static fn(): bool => Geometry::isPath('M1e2 0'),
                1,
            ],
            'lower bound other than zero' => [
                static fn(): bool => Geometry::numberInRange('2', 1),
                1,
            ],
            'maximum other than the default' => [
                static fn(): bool => Geometry::numberInRange('0.5', 0, 1),
                1,
            ],
            'minus sign with a lower bound of zero' => [
                static fn(): bool => Geometry::isLength('-0', true),
                1,
            ],
            'seven integer digits' => [
                static fn(): bool => Geometry::isPoints('1000000 0'),
                1,
            ],
            'seven integer digits with leading zeros' => [
                static fn(): bool => Geometry::isPoints('0000001 0000002'),
                2,
            ],
        ];
    }

    /**
     * @return array<string, array{Closure(): bool}>
     */
    public static function simpleNumbers(): array
    {
        return [
            'arc radii with a lower bound of zero' => [
                static fn(): bool => Geometry::isPath('M0 0A5 5 0 0 1 1 1'),
            ],
            'coordinates without a lower bound' => [
                static fn(): bool => Geometry::isPath('M1 2L-3 .5'),
            ],
            'fraction after six integer digits' => [
                static fn(): bool => Geometry::isPath('M999999.999 0'),
            ],
            'plus sign with a lower bound of zero' => [
                static fn(): bool => Geometry::isLength('+5.5px', true),
            ],
            'six integer digits' => [
                static fn(): bool => Geometry::isPoints('123456 -654321'),
            ],
            'unsigned length with a lower bound of zero' => [
                static fn(): bool => Geometry::isLength('5', true),
            ],
        ];
    }
}
