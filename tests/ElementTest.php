<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svgsanitizer\Sanitizer;
use uiawesome\svgsanitizer\tests\provider\ElementProvider;
use uiawesome\svgsanitizer\tests\support\TestCase;

/**
 * Contract tests for the element nesting and text rules applied by {@see Sanitizer}.
 *
 * {@see ElementProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class ElementTest extends TestCase
{
    #[DataProviderExternal(ElementProvider::class, 'nesting')]
    public function testKeepsOnlyAllowedChildrenAndLabelText(string $content, string $expected): void
    {
        self::assertSame(
            $expected === '' ? self::SVG_EMPTY : self::SVG_OPEN . $expected . '</svg>',
            (new Sanitizer())->sanitize(self::SVG_OPEN . $content . '</svg>'),
            'Only allowed children and label text must remain.',
        );
    }
}
