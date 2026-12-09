<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svgsanitizer\Sanitizer;
use uiawesome\svgsanitizer\tests\provider\MarkupProvider;
use uiawesome\svgsanitizer\tests\support\TestCase;

/**
 * Contract tests for the exact inline markup that {@see Sanitizer} emits.
 *
 * {@see MarkupProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class InlineIconContractTest extends TestCase
{
    public function testEmptyLabelsAreStableAcrossTwoPasses(): void
    {
        $source = self::SVG_OPEN . '<title><![CDATA[]]></title><desc><![CDATA[]]><![CDATA[]]></desc></svg>';

        $sanitizer = new Sanitizer();

        $first = $sanitizer->sanitize($source);

        self::assertSame(
            self::SVG_OPEN . '<title/><desc/></svg>',
            $first,
            'Empty CDATA must leave empty labels.',
        );
        self::assertSame(
            $first,
            $sanitizer->sanitize($first),
            'The second pass must return the same bytes.',
        );
    }

    public function testExternalArtAndEditorMetadataAreOmittedWhileGeometrySurvives(): void
    {
        $source = '<svg xmlns="' . self::SVG_NAMESPACE . '" xmlns:editor="urn:example:editor">'
            . '<metadata><editor:note>Draft</editor:note></metadata>'
            . '<image href="https://example.invalid/drawing.svg"/>'
            . '<a href="https://example.invalid/"><circle r="4"/></a>'
            . '<path editor:id="path-1" href="https://example.invalid/" d="M0 0L2 3"/>'
            . '</svg>';

        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0L2 3"/></svg>',
            (new Sanitizer())->sanitize($source),
            'Only the path geometry must remain.',
        );
    }

    public function testKeepsExplicitSizesAndLeavesMissingSizesToTheRenderer(): void
    {
        $sanitizer = new Sanitizer();

        foreach (['viewBox="0 0 12 9"', 'width="12px" height="0" viewBox="0 0 12 9"'] as $attributes) {
            $icon = '<svg xmlns="' . self::SVG_NAMESPACE . '" ' . $attributes . '/>';

            self::assertSame(
                $icon,
                $sanitizer->sanitize($icon),
                'The sizing attributes must stay unchanged.',
            );
        }
    }

    public function testRetainsLabelSpacingAndEmitsOnlyInlineMarkup(): void
    {
        $source = '<?xml version="1.0"?>' . "\n" . self::SVG_OPEN
            . "\n  " . '<title xml:space="preserve">  Train   stop  </title>'
            . "\n  " . "<desc>Line one\r\nLine two</desc>\n</svg>";

        self::assertSame(
            self::SVG_OPEN . "<title>  Train   stop  </title><desc>Line one\nLine two</desc></svg>",
            (new Sanitizer())->sanitize($source),
            'Labels must keep their spacing without a declaration or formatting.',
        );
    }

    #[DataProviderExternal(MarkupProvider::class, 'serializedIcons')]
    public function testWritesCharacterReferencesAndEmptyElementTags(string $input, string $expected): void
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
