<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svg\sanitizer\tests\provider\XmlInputProvider;
use uiawesome\svg\sanitizer\tests\support\TestCase;
use uiawesome\svg\sanitizer\XmlInput;

/**
 * Unit tests for the {@see XmlInput} lexical pre-filter, whose verdict the XML parser would otherwise mask.
 *
 * {@see XmlInputProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class XmlInputTest extends TestCase
{
    #[DataProviderExternal(XmlInputProvider::class, 'accepted')]
    public function testAcceptsBoundedMarkup(string $xml): void
    {
        self::assertTrue(
            XmlInput::accepts($xml),
            'The document must reach the XML parser.',
        );
    }

    #[DataProviderExternal(XmlInputProvider::class, 'rejected')]
    public function testRejectsMalformedOrUnboundedMarkup(string $xml): void
    {
        self::assertFalse(
            XmlInput::accepts($xml),
            'The document must be rejected before parsing.',
        );
    }
}
