<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use Closure;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svg\sanitizer\Geometry;
use uiawesome\svg\sanitizer\tests\provider\GeometryProvider;
use uiawesome\svg\sanitizer\tests\support\{MockerExtension, TestCase};
use Xepozz\InternalMocker\MockerState;

use function is_array;

/**
 * Unit tests for the path that {@see Geometry} takes to bound a number, which the verdict alone does not show.
 *
 * {@see GeometryProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class GeometryTest extends TestCase
{
    /**
     * @param Closure(): bool $validate
     */
    #[DataProviderExternal(GeometryProvider::class, 'exactNumbers')]
    public function testNumbersThatCanReachABoundUseTheExactComparison(Closure $validate, int $expected): void
    {
        $validate();

        self::assertSame(
            $expected,
            self::exactComparisons(),
            'Each of these tokens must be extracted and compared exactly.',
        );
    }

    /**
     * @param Closure(): bool $validate
     */
    #[DataProviderExternal(GeometryProvider::class, 'simpleNumbers')]
    public function testNumbersWithinTheBoundsByShapeSkipTheExactComparison(Closure $validate): void
    {
        self::assertTrue(
            $validate(),
            'The value must be accepted.',
        );
        self::assertSame(
            0,
            self::exactComparisons(),
            'No token may be extracted for the exact comparison.',
        );
    }

    /**
     * Counts the tokens that the current test extracted with a length, which only the exact comparison does.
     */
    private static function exactComparisons(): int
    {
        $count = 0;

        foreach (MockerState::getTraces(MockerExtension::SOURCE_NAMESPACE, 'substr') as $trace) {
            if (is_array($trace) && is_array($trace['arguments'] ?? null) && isset($trace['arguments'][2])) {
                ++$count;
            }
        }

        return $count;
    }
}
