<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer;

use DOMDocument;
use DOMElement;
use DOMText;

use function count;
use function defined;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function strlen;
use function strtr;

/**
 * Rebuilds untrusted static SVG icons as bounded markup for inline rendering.
 *
 * {@see XmlInput} bounds the input before parsing, and {@see StaticIconPolicy} decides which elements, attributes and
 * text the rebuilt icon keeps. Instances hold no per-document state, so one instance can be reused.
 *
 * @see https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/examples.md
 */
final class Sanitizer
{
    /**
     * Character references of an attribute value, as libxml writes them in a double-quoted value.
     */
    private const array ATTRIBUTE_ESCAPES = [
        '&' => '&amp;',
        '<' => '&lt;',
        '>' => '&gt;',
        '"' => '&quot;',
        "\t" => '&#9;',
        "\n" => '&#10;',
        "\r" => '&#13;',
    ];
    /**
     * SVG namespace URI. The root and every kept element must belong to it.
     */
    private const string SVG = 'http://www.w3.org/2000/svg';
    /**
     * Character references of text content, as libxml writes them; tabs and line feeds stay literal.
     */
    private const array TEXT_ESCAPES = [
        '&' => '&amp;',
        '<' => '&lt;',
        '>' => '&gt;',
        "\r" => '&#13;',
    ];

    /**
     * Rebuilds an SVG icon from untrusted bytes.
     *
     * The input must be UTF-8 XML 1.0 of at most 256 KiB with a single `svg` root in the SVG namespace, which may be
     * written with a prefix. Kept elements are re-emitted without a prefix; everything outside the policy is dropped.
     * The result has no XML declaration, is at most 256 KiB long and returns the same bytes when sanitized again.
     *
     * The caller's libxml error mode is restored and an initially empty diagnostic buffer is left empty. Diagnostics
     * the caller had already buffered are kept, and those of a rejected document can remain after them.
     *
     * @param string $svg Untrusted SVG document bytes.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected or the markup would exceed
     * 256 KiB.
     */
    public function sanitize(string $svg): string|false
    {
        if (!XmlInput::accepts($svg)) {
            return false;
        }

        $root = self::parse($svg);

        if ($root === null || $root->namespaceURI !== self::SVG || $root->localName !== 'svg') {
            return false;
        }

        $xml = '';

        self::appendElement($root, 'svg', $xml, ' xmlns="' . self::SVG . '"');

        // Escaping can only grow the text, so the input limit also bounds the output to keep it reusable as input.
        return strlen($xml) <= XmlInput::MAX_BYTES
            ? $xml
            : false;
    }

    /**
     * Appends the markup of an SVG element with the attributes, text and children that the policy keeps.
     *
     * Only unqualified attributes and child elements in the SVG namespace are considered; a discarded child loses its
     * entire subtree. Empty text nodes, such as empty CDATA sections, are skipped so that a second pass is stable. The
     * markup matches what libxml writes for a copy built with DOM: names without a prefix, `<name/>` for an element
     * without content, and the character references of {@see self::ATTRIBUTE_ESCAPES} and {@see self::TEXT_ESCAPES}.
     *
     * @param DOMElement $source Element in the SVG namespace.
     * @param string $name Local name of the source element, which the policy has accepted.
     * @param string $xml Markup written so far; the element is appended to it.
     * @param string $declaration Namespace declaration of the root start tag, empty for other elements.
     */
    private static function appendElement(
        DOMElement $source,
        string $name,
        string &$xml,
        string $declaration = '',
    ): void {
        $xml .= "<{$name}{$declaration}";

        foreach ($source->attributes as $attribute) {
            if (
                $attribute->namespaceURI === null
                && StaticIconPolicy::allowsAttribute($name, $attribute->name, $attribute->value)
            ) {
                $xml .= " {$attribute->name}=\"" . strtr($attribute->value, self::ATTRIBUTE_ESCAPES) . '"';
            }
        }

        $empty = true;

        foreach ($source->childNodes as $child) {
            if ($child instanceof DOMText && $child->data !== '' && StaticIconPolicy::allowsText($name)) {
                $xml .= ($empty ? '>' : '') . strtr($child->data, self::TEXT_ESCAPES);

                $empty = false;
            } elseif (
                $child instanceof DOMElement
                && $child->namespaceURI === self::SVG
                && $child->localName !== null
                && StaticIconPolicy::allowsChild($name, $child->localName)
            ) {
                $xml .= $empty ? '>' : '';
                $empty = false;

                self::appendElement($child, $child->localName, $xml);
            }
        }

        $xml .= $empty
            ? '/>'
            : "</{$name}>";
    }

    /**
     * Parses a document that {@see XmlInput} accepted and restores the caller's libxml error state.
     *
     * External resources, DTD validation and entity substitution are disabled. XmlInput already rejects every DTD,
     * so these settings are defense in depth.
     *
     * @param string $svg Document bytes accepted by {@see XmlInput::accepts()}.
     *
     * @phpstan-param non-empty-string $svg
     *
     * @return DOMElement|null Document element, or `null` if libxml fails or reports any new diagnostic.
     */
    private static function parse(string $svg): DOMElement|null
    {
        $document = new DOMDocument();

        $document->resolveExternals = false;
        $document->substituteEntities = false;
        $document->validateOnParse = false;

        $buffering = libxml_use_internal_errors(true);
        $priorErrors = $buffering ? count(libxml_get_errors()) : 0;

        $options = LIBXML_NONET | LIBXML_COMPACT;

        // Not every PHP build defines this flag; the other settings already exclude external entities.
        if (defined('LIBXML_NO_XXE')) {
            $options |= LIBXML_NO_XXE;
        }

        try {
            // libxml can build a tree despite namespace errors, so any new diagnostic rejects the document.
            if (!$document->loadXML($svg, $options) || count(libxml_get_errors()) !== $priorErrors) {
                return null;
            }

            return $document->documentElement;
        } finally {
            if (!$buffering) {
                libxml_use_internal_errors(false);
            } elseif ($priorErrors === 0 && libxml_get_errors() !== []) {
                // An initially empty queue contains only diagnostics from this parse.
                libxml_clear_errors();
            }
        }
    }
}
