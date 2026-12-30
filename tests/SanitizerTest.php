<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\Attributes\{DataProviderExternal, Group};
use uiawesome\svg\sanitizer\Sanitizer;
use uiawesome\svg\sanitizer\tests\provider\DocumentProvider;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Contract tests for the public {@see Sanitizer} API and its serialized XML.
 *
 * {@see DocumentProvider} for test case data providers.
 */
#[Group('svg-sanitizer')]
final class SanitizerTest extends TestCase
{
    #[DataProviderExternal(DocumentProvider::class, 'validXmlPrefixes')]
    public function testAcceptsUtf8Xml(string $prefix): void
    {
        $svg = $prefix . self::SVG_OPEN . '<title>Été</title></svg>';

        $root = self::readIcon(new Sanitizer()->sanitize($svg));

        self::assertSame(
            'Été',
            $root->textContent,
            'The XML preamble must preserve Unicode text.',
        );
    }

    public function testConsumerReadsStaticShapesAndGeometry(): void
    {
        $root = self::sanitizeFixture('seed-cabinet.svg');

        self::assertSame(
            '-3 -2 54 38',
            $root->getAttribute('viewBox'),
            'The drawing viewport must survive.',
        );

        $group = $root
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'g')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $group,
            'The drawing group must remain in the SVG namespace.',
        );
        self::assertSame(
            '#D9B36E',
            $group->getAttribute('fill'),
            'The cabinet must keep its fill color.',
        );
        self::assertSame(
            'navy',
            $group->getAttribute('stroke'),
            'The group must keep its stroke setting.',
        );

        $expected = [
            'rect' => [
                'x' => '1.5',
                'y' => '1',
                'width' => '44',
                'height' => '30',
                'rx' => '3',
                'stroke' => 'none',
            ],
            'line' => [
                'x1' => '4',
                'y1' => '16',
                'x2' => '43',
                'y2' => '16',
            ],
            'ellipse' => [
                'cx' => '12',
                'cy' => '9',
                'rx' => '5.5',
                'ry' => '2.75',
            ],
            'path' => [
                'd' => 'M9 10Q12 6 16 8',
                'fill' => 'none',
            ],
            'polygon' => ['points' => '6,20 20,20 21,28 5,28'],
            'polyline' => ['points' => '6,20 13,25 20,20'],
            'circle' => [
                'cx' => '39',
                'cy' => '25',
                'r' => '1.5',
                'fill' => 'currentColor',
            ],
        ];

        $names = [];

        foreach ($group->getElementsByTagName('*') as $shape) {
            $name = $shape->localName;

            self::assertIsString(
                $name,
                'Every child must have a local name.',
            );

            $names[] = $name;

            self::assertArrayHasKey(
                $name,
                $expected,
                'Every child must be a static drawing primitive.',
            );
            self::assertSame(
                self::SVG_NAMESPACE,
                $shape->namespaceURI,
                'Shapes must retain their namespace.',
            );

            foreach ($expected[$name] as $attribute => $value) {
                self::assertSame(
                    $value,
                    $shape->getAttribute($attribute),
                    "The '$attribute' value on '$name' must survive.",
                );
            }
        }

        self::assertSame(
            array_keys($expected),
            $names,
            'The group must preserve drawing order.',
        );
    }

    public function testLabelsRoundTripAsUnicodeText(): void
    {
        $root = self::sanitizeFixture('seed-cabinet.svg');

        $labels = [
            'title' => 'Armoire à graines & semences',
            'desc' => 'Lot n° 7 : 3 < 5 & 8 > 6',
        ];

        foreach ($labels as $name => $expected) {
            $element = $root
                ->getElementsByTagNameNS(self::SVG_NAMESPACE, $name)
                ->item(0);

            self::assertInstanceOf(
                DOMElement::class,
                $element,
                "The '$name' label must be present.",
            );
            self::assertSame(
                0,
                $element->childElementCount,
                'Labels must contain plain text.',
            );
            self::assertSame(
                $expected,
                $element->textContent,
                'Text must decode exactly once.',
            );
        }
    }

    #[DataProviderExternal(DocumentProvider::class, 'equivalentDocuments')]
    public function testNormalizesEquivalentXmlSyntax(string $input, string $expected): void
    {
        self::assertSame(
            $expected,
            new Sanitizer()->sanitize($input),
            'The rebuilt markup must be canonical.',
        );
    }

    public function testRebuildFiltersNamespacesAttributesAndSubtrees(): void
    {
        $root = self::sanitizeFixture('harbor-proof.svg');

        $names = [];

        foreach ($root->getElementsByTagName('*') as $element) {
            $names[] = $element->localName;

            self::assertSame(
                self::SVG_NAMESPACE,
                $element->namespaceURI,
                'Every retained element must be in the SVG namespace.',
            );
        }

        self::assertSame(
            [
                'title',
                'desc',
                'g',
                'ellipse',
                'polyline',
            ],
            $names,
            'Filtered branches must lose their descendants.',
        );

        $title = $root
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'title')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $title,
            'The label must stay in the SVG namespace.',
        );
        self::assertSame(
            'Marée & sel',
            $title->textContent,
            'The label must keep only direct text.',
        );

        $description = $root
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'desc')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $description,
            'The description must remain in the drawing.',
        );
        self::assertSame(
            'Sounding 6 < 9 on <!DOCTYPE tide-sheet>',
            $description->textContent,
            'Text and CDATA adjacent to a discarded element must remain in order.',
        );
        self::assertSame(
            "Helmsman's almanac",
            $root->getAttribute('aria-label'),
            'The apostrophe must decode once.',
        );
        self::assertFalse(
            $root->hasAttribute('data-proof'),
            'Delimiters in an unknown attribute must remain data.',
        );
        self::assertFalse(
            $root->hasAttribute('id'),
            'The source identifier must be removed.',
        );
        self::assertFalse(
            $root->hasAttribute('class'),
            'The source class must be removed.',
        );

        $group = $root
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'g')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $group,
            'The retained group must be addressable by namespace.',
        );
        self::assertCount(
            0,
            $group->attributes,
            'The group must omit CSS, event, link and foreign attributes.',
        );

        $ellipse = $group
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'ellipse')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $ellipse,
            'The printed ellipse must stay in the drawing.',
        );
        self::assertFalse(
            $ellipse->hasAttribute('fill'),
            'A paint reference must be removed.',
        );
        self::assertSame(
            'teal',
            $ellipse->getAttribute('stroke'),
            'A valid sibling attribute must survive.',
        );
        self::assertSame(
            '3.5',
            $ellipse->getAttribute('rx'),
            'The horizontal radius must survive.',
        );
        self::assertSame(
            '1.25',
            $ellipse->getAttribute('ry'),
            'The vertical radius must survive.',
        );
        self::assertSame(
            '1.25',
            $ellipse->getAttribute('ry'),
            'The vertical radius must survive.',
        );

        $wave = $group
            ->getElementsByTagNameNS(self::SVG_NAMESPACE, 'polyline')
            ->item(0);

        self::assertInstanceOf(
            DOMElement::class,
            $wave,
            'The wave must stay in the drawing.',
        );
        self::assertCount(
            1,
            $wave->attributes,
            'A qualified attribute must never become an unqualified attribute.',
        );
        self::assertSame(
            '4,17 10,13 16,17 22,12',
            $wave->getAttribute('points'),
            'The wave coordinates must survive.',
        );
        self::assertInstanceOf(
            DOMDocument::class,
            $root->ownerDocument,
            'The root must belong to the parsed document.',
        );

        $xpath = new DOMXPath($root->ownerDocument);

        self::assertSame(
            0.0,
            $xpath->evaluate('count(//comment() | //processing-instruction())'),
            'Annotations must be removed.',
        );
    }

    #[DataProviderExternal(DocumentProvider::class, 'invalidDocuments')]
    public function testRejectsInvalidDocuments(string $input): void
    {
        self::assertFalse(
            new Sanitizer()->sanitize($input),
            'The caller must receive a failure result.',
        );
    }

    public function testRepeatedCallsAreIndependentAndIdempotent(): void
    {
        $sanitizer = new Sanitizer();

        $input = self::fixture('harbor-proof.svg');
        $clean = $sanitizer->sanitize($input);

        self::assertIsString(
            $clean,
            'The first call must produce XML.',
        );
        self::assertFalse(
            $sanitizer->sanitize('<svg'),
            'A truncated call must report failure.',
        );
        self::assertSame(
            $clean,
            $sanitizer->sanitize($input),
            'An earlier failure must not affect the next call.',
        );
        self::assertSame(
            $clean,
            $sanitizer->sanitize($clean),
            'Reprocessing output must preserve its bytes.',
        );
    }

    public function testSerializesOnlyAllowlistedNames(): void
    {
        // Written out so that the test does not trust the policy it checks.
        $elements = [
            'circle',
            'desc',
            'ellipse',
            'g',
            'line',
            'path',
            'polygon',
            'polyline',
            'rect',
            'svg',
            'title',
        ];
        $attributes = [
            'aria-hidden',
            'aria-label',
            'clip-rule',
            'cx',
            'cy',
            'd',
            'fill',
            'fill-opacity',
            'fill-rule',
            'focusable',
            'height',
            'opacity',
            'pathLength',
            'points',
            'preserveAspectRatio',
            'r',
            'role',
            'rx',
            'ry',
            'stroke',
            'stroke-dasharray',
            'stroke-dashoffset',
            'stroke-linecap',
            'stroke-linejoin',
            'stroke-miterlimit',
            'stroke-opacity',
            'stroke-width',
            'transform',
            'vector-effect',
            'version',
            'viewBox',
            'width',
            'x',
            'x1',
            'x2',
            'y',
            'y1',
            'y2',
        ];
        $foreignElements = [
            'G',
            'Path',
            'TITLE',
            'a',
            'animate',
            'clipPath',
            'defs',
            'feImage',
            'filter',
            'foreignObject',
            'image',
            'linearGradient',
            'marker',
            'mask',
            'metadata',
            'pattern',
            's:script',
            'script',
            'set',
            'style',
            'switch',
            'symbol',
            'text',
            'use',
            'view',
            'x:rect',
        ];
        $prefixedElements = [
            's:g',
            's:title',
        ];
        $foreignAttributes = [
            'D',
            'Fill',
            'VIEWBOX',
            'class',
            'href',
            'id',
            'onclick',
            'onload',
            'style',
            'tabindex',
            'viewbox',
            'x:fill',
            'xlink:href',
        ];
        $markup = ' xml:space="preserve"';

        foreach ([...$attributes, ...$foreignAttributes] as $name) {
            $markup .= ' ' . $name . '="1"';
        }

        $content = '';

        foreach ([...$elements, ...$foreignElements, ...$prefixedElements] as $name) {
            $content .= "<{$name}{$markup}><title>t</title><desc>d</desc><rect{$markup}/></{$name}>";
        }

        $input = '<svg xmlns="' . self::SVG_NAMESPACE . '" xmlns:s="' . self::SVG_NAMESPACE . '"'
            . ' xmlns:x="urn:example:x" xmlns:xlink="http://www.w3.org/1999/xlink"' . $markup . '>'
            . $content . '</svg>';

        $root = self::readIcon(new Sanitizer()->sanitize($input));

        $kept = [];

        foreach ([$root, ...$root->getElementsByTagName('*')] as $element) {
            $kept[] = $element->localName;

            self::assertContains(
                $element->localName,
                $elements,
                'Every element name must be on the allowlist.',
            );
            self::assertSame(
                self::SVG_NAMESPACE,
                $element->namespaceURI,
                'Every element must use the SVG namespace.',
            );
            self::assertSame(
                '',
                $element->prefix,
                'Every element must be written without a prefix.',
            );

            foreach ($element->attributes as $attribute) {
                self::assertContains(
                    $attribute->name,
                    $attributes,
                    'Every attribute name must be on the allowlist.',
                );
                self::assertNull(
                    $attribute->namespaceURI,
                    'Every attribute must be unqualified.',
                );
            }
        }

        $kept = array_unique($kept);

        sort($kept);

        self::assertSame(
            $elements,
            $kept,
            'The input must keep every allowlisted element at least once.',
        );
    }

    public function testUnsupportedFeaturesCannotPromoteTheirChildren(): void
    {
        $unsupported = [
            'a',
            'animate',
            'defs',
            'filter',
            'foreignObject',
            'image',
            'linearGradient',
            'svg',
            'use',
        ];

        $input = self::SVG_OPEN . '<script/><style/>';

        foreach ($unsupported as $name) {
            $input .= <<<SVG
                <{$name}><path d="M0 0"/></{$name}>
                SVG;
        }

        $root = self::readIcon(new Sanitizer()->sanitize($input . '<rect width="2"/></svg>'));

        self::assertSame(
            1,
            $root->getElementsByTagName('*')->length,
            'Only the supported shape must remain.',
        );
        self::assertSame(
            'rect',
            $root->firstElementChild?->localName,
            'The remaining element must be the shape.',
        );
    }

    private static function fixture(string $filename): string
    {
        $input = file_get_contents(__DIR__ . '/support/fixture/' . $filename);

        self::assertIsString(
            $input,
            'The source fixture must be readable.',
        );

        return $input;
    }

    private static function sanitizeFixture(string $filename): DOMElement
    {
        return self::readIcon(new Sanitizer()->sanitize(self::fixture($filename)));
    }
}
