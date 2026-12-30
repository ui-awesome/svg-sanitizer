<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svg\sanitizer\Sanitizer;
use uiawesome\svg\sanitizer\tests\provider\ClassRuleProvider;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Contract tests for the stylesheet class rules that {@see Sanitizer} turns into presentation attributes.
 *
 * {@see ClassRuleProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class ClassRuleTest extends TestCase
{
    #[DataProviderExternal(ClassRuleProvider::class, 'ignoredStyleSheets')]
    public function testIgnoresStyleSheetsOutsideTheSubset(string $style): void
    {
        $sanitizer = new Sanitizer();

        $unstyled = $sanitizer->sanitize(self::SVG_OPEN . $style . '<path d="M0 0"/></svg>');

        self::assertIsString(
            $unstyled,
            'The control document must be accepted.',
        );
        self::assertSame(
            $unstyled,
            $sanitizer->sanitize(self::SVG_OPEN . $style . ClassRuleProvider::PATH . '</svg>'),
            'The stylesheet must add no attribute.',
        );
    }

    public function testKeepsThePaintOfAnEditorExportWithStyleElements(): void
    {
        $input = file_get_contents(__DIR__ . '/support/fixture/meadow-export.svg');

        self::assertIsString(
            $input,
            'The source fixture must be readable.',
        );

        $sanitizer = new Sanitizer();

        $output = $sanitizer->sanitize($input);

        self::assertSame(
            '<svg xmlns="' . self::SVG_NAMESPACE . '" version="1.1" viewBox="0 0 48 32"><g>'
            . '<path d="M0,32C8,18,20,14,32,20c6,3,11,7,16,12H0z" fill="#2E7D5B"/>'
            . '<g transform="matrix(1,0,0,1,30,2)"><path d="M8,0c4.4,0,8,3.6,8,8s-3.6,8-8,8S0,12.4,0,8S3.6,0,8,0z'
            . ' M8,4c-2.2,0-4,1.8-4,4s1.8,4,4,4s4-1.8,4-4    S10.2,4,8,4z" fill-rule="evenodd" clip-rule="evenodd"'
            . ' fill="#E0A526"/></g>'
            . '<polyline points="4,26 12,22 20,25" fill="none" stroke="#1B3A4B" stroke-width="1.5"'
            . ' stroke-linecap="round"/>'
            . '</g></svg>',
            $output,
            'Each shape must carry the paint of its class.',
        );
        self::assertSame(
            $output,
            $sanitizer->sanitize($output),
            'A second pass must return the same bytes.',
        );
    }

    public function testLeavesNoStylesheetClassOrIdentifierInTheMarkup(): void
    {
        $input = self::SVG_OPEN . '<style id="theme">.a{fill:red}</style>'
            . '<g id="layer" class="a" style="opacity:.5"><path class="a" id="shape" d="M0 0"/></g></svg>';

        $root = self::readIcon(new Sanitizer()->sanitize($input));

        $names = [];

        foreach ([$root, ...$root->getElementsByTagName('*')] as $element) {
            $names[] = $element->localName;

            foreach (['class', 'id', 'style'] as $attribute) {
                self::assertFalse(
                    $element->hasAttribute($attribute),
                    "The '$attribute' attribute must be removed.",
                );
            }
        }

        self::assertSame(
            ['svg', 'g', 'path'],
            $names,
            'The style element must be removed.',
        );
    }

    #[DataProviderExternal(ClassRuleProvider::class, 'resolvedDocuments')]
    public function testResolvesClassRulesIntoPresentationAttributes(string $input, string $expected): void
    {
        $sanitizer = new Sanitizer();

        $output = $sanitizer->sanitize($input);

        self::assertSame(
            $expected,
            $output,
            'The markup must match byte for byte.',
        );
        self::assertSame(
            $output,
            $sanitizer->sanitize($expected),
            'A second pass must return the same bytes.',
        );
    }
}
