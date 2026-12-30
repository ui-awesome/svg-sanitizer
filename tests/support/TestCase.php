<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\support;

use DOMDocument;
use DOMElement;

/**
 * Base test case with the SVG namespace and a reader for sanitized icons.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    /**
     * Empty root element in the SVG namespace.
     */
    public const string SVG_EMPTY = '<svg xmlns="http://www.w3.org/2000/svg"/>';
    /**
     * SVG namespace URI, written out so that the tests pin it independently of the implementation.
     */
    public const string SVG_NAMESPACE = 'http://www.w3.org/2000/svg';
    /**
     * Start tag of a root element in the SVG namespace.
     */
    public const string SVG_OPEN = '<svg xmlns="http://www.w3.org/2000/svg">';

    /**
     * Loads sanitizer output as a DOM consumer would and returns its root element.
     *
     * @param false|string $output Result of the sanitizer.
     *
     * @return DOMElement Root `svg` element in the SVG namespace.
     */
    protected static function readIcon(string|false $output): DOMElement
    {
        if ($output === false) {
            self::fail(
                'A supported icon must produce XML.',
            );
        }

        self::assertNotSame(
            '',
            $output,
            'The XML must not be empty.',
        );

        $document = new DOMDocument();

        self::assertTrue(
            $document->loadXML($output),
            'A DOM consumer must be able to read the sanitized XML.',
        );

        $root = $document->documentElement;

        self::assertInstanceOf(
            DOMElement::class,
            $root,
            'The document must have a root element.',
        );
        self::assertSame(
            'svg',
            $root->localName,
            'The root name must be preserved.',
        );
        self::assertSame(
            self::SVG_NAMESPACE,
            $root->namespaceURI,
            'The root must use the standard SVG namespace.',
        );

        return $root;
    }
}
