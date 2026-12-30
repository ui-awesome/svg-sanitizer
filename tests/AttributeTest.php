<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use DOMElement;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use uiawesome\html\helper\Encode;
use uiawesome\svg\sanitizer\Sanitizer;
use uiawesome\svg\sanitizer\tests\provider\AttributeProvider;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Contract tests for the static attribute grammars applied by {@see Sanitizer}.
 *
 * {@see AttributeProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class AttributeTest extends TestCase
{
    #[DataProviderExternal(AttributeProvider::class, 'unsupportedValues')]
    public function testDropsUnsupportedValuesAndContexts(string $element, string $attribute, string $value): void
    {
        $result = self::readElement($element, $attribute, $value);

        self::assertFalse(
            $result->hasAttribute($attribute),
            'The unsupported attribute must be removed.',
        );
    }

    public function testEncodedLabelAndTitleRoundTripThroughTheConsumerDom(): void
    {
        $label = 'Élodie & "Ana" — l\'été';
        $title = 'Crème <fraîche> &amp; "lait"';
        $input = '<svg xmlns="' . self::SVG_NAMESPACE . '" aria-label="' . Encode::value($label) . '">'
            . '<title>' . Encode::content($title) . '</title></svg>';

        $root = self::sanitizeAndFind($input, 'svg');

        self::assertSame(
            $label,
            $root->getAttribute('aria-label'),
            'The label must retain its punctuation and accents.',
        );

        $element = $root->getElementsByTagNameNS(self::SVG_NAMESPACE, 'title')->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $element,
            'The title must remain in the SVG namespace.',
        );
        self::assertSame(
            0,
            $element->childElementCount,
            'Angle brackets in the title must remain text.',
        );
        self::assertSame(
            $title,
            $element->textContent,
            'Literal entity spellings and quotes must round-trip.',
        );
    }

    #[DataProviderExternal(AttributeProvider::class, 'supportedValues')]
    public function testPreservesSupportedValues(string $element, string $attribute, string $value): void
    {
        $result = self::readElement($element, $attribute, $value);

        self::assertSame(
            $value,
            $result->getAttribute($attribute),
            'A valid attribute must keep its value.',
        );
    }

    #[TestWith(['svg', 'aria-label', 'Icon', 256], 'accessible label')]
    #[TestWith(['g', 'transform', 'translate(1)', 512], 'transform list')]
    #[TestWith(['path', 'd', 'M0 0', 65_536], 'any other attribute')]
    public function testValueBudgetIncludesSurroundingSpaces(
        string $element,
        string $attribute,
        string $value,
        int $maximum,
    ): void {
        $atLimit = str_pad($value, $maximum, ' ');

        $allowed = self::readElement($element, $attribute, $atLimit);

        self::assertSame(
            $value,
            trim($allowed->getAttribute($attribute)),
            'The value at the byte limit must survive.',
        );

        $overLimit = self::readElement($element, $attribute, $atLimit . ' ');

        self::assertFalse(
            $overLimit->hasAttribute($attribute),
            'One extra space must exceed the raw value budget.',
        );
    }

    private static function readElement(string $element, string $attribute, string $value): DOMElement
    {
        $attributeXml = "{$attribute}=\"" . Encode::value($value) . '"';
        $start = '<svg xmlns="' . self::SVG_NAMESPACE . '"';
        $input = $element === 'svg' ? "$start $attributeXml/>" : "$start><$element $attributeXml/></svg>";

        return self::sanitizeAndFind($input, $element);
    }

    private static function sanitizeAndFind(string $input, string $element): DOMElement
    {
        $root = self::readIcon(new Sanitizer()->sanitize($input));

        if ($element === 'svg') {
            return $root;
        }

        $match = $root->getElementsByTagNameNS(self::SVG_NAMESPACE, $element)->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $match,
            'The requested element must remain accessible by its SVG name.',
        );

        return $match;
    }
}
