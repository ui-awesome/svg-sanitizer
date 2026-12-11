<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer;

use DOMDocument;
use DOMElement;
use DOMText;

use function array_map;
use function count;
use function defined;
use function explode;
use function in_array;
use function libxml_clear_errors;
use function libxml_get_errors;
use function libxml_use_internal_errors;
use function max;
use function preg_match;
use function preg_replace_callback;
use function preg_split;
use function str_contains;
use function str_starts_with;
use function strcspn;
use function strlen;
use function strspn;
use function strtolower;
use function strtr;
use function substr;
use function trim;

/**
 * Rebuilds untrusted static SVG icons as bounded markup for inline rendering.
 *
 * {@see XmlInput} bounds the input before parsing, and {@see StaticIconPolicy} decides which elements, attributes,
 * stylesheet declarations and text the rebuilt icon keeps. Instances hold no per-document state, so one instance can
 * be reused.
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
     * Maximum number of class selectors in the stylesheets of a document; beyond it, no class rule applies.
     */
    private const int MAX_CLASS_SELECTORS = 1_024;
    /**
     * Maximum number of class names on an element whose class rules apply.
     */
    private const int MAX_CLASS_TOKENS = 8;
    /**
     * Maximum combined byte length of the stylesheets of a document; beyond it, no class rule applies.
     */
    private const int MAX_STYLE_BYTES = 65_536;
    /**
     * SVG namespace URI. The root and every kept element must belong to it, except labels without a namespace.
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
     * Simple class rules of the root's stylesheets become presentation attributes; the stylesheets and classes are not
     * kept. The result has no XML declaration, is at most 256 KiB long and returns the same bytes when sanitized again.
     *
     * The caller's libxml error mode is restored and an initially empty diagnostic buffer is left empty. Diagnostics
     * the caller had already buffered are kept, and those of a rejected document can remain after them.
     *
     * @param string $svg Untrusted SVG document bytes.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected or the markup would exceed
     * 256 KiB.
     *
     * @see https://github.com/ui-awesome/svg-sanitizer/blob/main/README.md#what-survives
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

        self::appendElement($root, 'svg', $xml, self::readClassRules($root), ' xmlns="' . self::SVG . '"');

        // Escaping can only grow the text, so the input limit also bounds the output to keep it reusable as input.
        return strlen($xml) <= XmlInput::MAX_BYTES
            ? $xml
            : false;
    }

    /**
     * Appends the markup of an SVG element with the attributes, text and children that the policy keeps.
     *
     * Only unqualified attributes are considered. Child elements must be in the SVG namespace, except `title` and
     * `desc` labels without a namespace, which become SVG labels; a discarded child loses its entire subtree. Class
     * rules override the presentation attributes of the same name and follow the element's own attributes. Empty text
     * nodes, such as empty CDATA sections, are skipped so that a second pass is stable. The markup matches what libxml
     * writes for a copy built with DOM: names without a prefix, `<name/>` for an element without content, and the
     * character references of {@see self::ATTRIBUTE_ESCAPES} and {@see self::TEXT_ESCAPES}.
     *
     * @param DOMElement $source Element in the SVG namespace, or a label without a namespace.
     * @param string $name Local name of the source element, which the policy has accepted.
     * @param string $xml Markup written so far; the element is appended to it.
     * @param array $rules Class rules from {@see readClassRules()}.
     * @param string $declaration Namespace declaration of the root start tag, empty for other elements.
     *
     * @phpstan-param array<string, array<string, array{int, string}>> $rules
     */
    private static function appendElement(
        DOMElement $source,
        string $name,
        string &$xml,
        array $rules,
        string $declaration = '',
    ): void {
        // Class rules can write more bytes than their source; once the markup exceeds the limit, which rejects the
        // document, nothing more is written.
        if (isset($xml[XmlInput::MAX_BYTES])) {
            return;
        }

        $styles = $rules === [] ? [] : self::resolveClasses($source->getAttribute('class'), $rules);

        $xml .= "<{$name}{$declaration}";

        foreach ($source->attributes as $attribute) {
            // Each read of a DOM property builds a new string, so the name is read once.
            $attributeName = $attribute->name;

            if (
                $attribute->namespaceURI === null
                && !isset($styles[$attributeName])
                && StaticIconPolicy::allowsAttribute($name, $attributeName, $attribute->value)
            ) {
                $xml .= " {$attributeName}=\"" . strtr($attribute->value, self::ATTRIBUTE_ESCAPES) . '"';
            }
        }

        foreach ($styles as $property => $value) {
            if (StaticIconPolicy::allowsAttribute($name, $property, $value)) {
                $xml .= " {$property}=\"" . strtr($value, self::ATTRIBUTE_ESCAPES) . '"';
            }
        }

        $empty = true;

        foreach ($source->childNodes as $child) {
            if ($child instanceof DOMText && $child->data !== '' && StaticIconPolicy::allowsText($name)) {
                $xml .= ($empty ? '>' : '') . strtr($child->data, self::TEXT_ESCAPES);

                $empty = false;
            } elseif (
                $child instanceof DOMElement
                && (
                    $child->namespaceURI === self::SVG
                    || ($child->namespaceURI === null && StaticIconPolicy::allowsText($child->localName ?? ''))
                )
                && $child->localName !== null
                && StaticIconPolicy::allowsChild($name, $child->localName)
            ) {
                $xml .= $empty ? '>' : '';
                $empty = false;

                self::appendElement($child, $child->localName, $xml, $rules);
            }
        }

        $xml .= $empty
            ? '/>'
            : "</{$name}>";
    }

    /**
     * Returns the offset of the brace that closes a block, counting nested blocks.
     *
     * @param string $sheet Stylesheet without comments and with empty strings.
     * @param int $offset Byte offset of the opening brace.
     *
     * @return int|null Byte offset of the closing brace, or `null` if the block is unterminated.
     */
    private static function blockEnd(string $sheet, int $offset): int|null
    {
        $depth = 1;

        do {
            $offset += 1 + strcspn($sheet, '{}', $offset + 1);

            if (!isset($sheet[$offset])) {
                return null;
            }

            $depth += $sheet[$offset] === '{' ? 1 : -1;
        } while ($depth > 0);

        return $offset;
    }

    /**
     * Splits the declarations of a block at the semicolons outside parentheses and square brackets.
     *
     * A semicolon inside a balanced pair belongs to the value around it, so the text between the pair never starts a
     * declaration. A closing character without an opening one is ignored, and an unclosed pair keeps the rest of the
     * block in its declaration.
     *
     * @param string $block Declarations between the braces, without comments and with empty strings.
     *
     * @return list<string> Declarations in source order.
     */
    private static function declarations(string $block): array
    {
        $declarations = [];
        $depth = 0;
        $start = 0;
        $offset = strcspn($block, ';()[]');

        while (isset($block[$offset])) {
            $character = $block[$offset];

            if ($character === '(' || $character === '[') {
                ++$depth;
            } elseif ($character !== ';') {
                $depth = max(0, $depth - 1);
            } elseif ($depth === 0) {
                $declarations[] = substr($block, $start, $offset - $start);
                $start = $offset + 1;
            }

            $offset += 1 + strcspn($block, ';()[]', $offset + 1);
        }

        $declarations[] = substr($block, $start);

        return $declarations;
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

    /**
     * Reads the class rules of the stylesheets that are children of the root.
     *
     * A `style` element in the SVG namespace contributes its direct text unless it has a `media` attribute or a `type`
     * other than `text/css`. Stylesheets of more than 64 KiB in all, or with more than 1,024 class selectors in all,
     * contribute no rule.
     *
     * @param DOMElement $root Root element of the document.
     *
     * @return array Declarations keyed by class name and lowercase property, each with the position of its selector
     * in document order.
     *
     * @phpstan-return array<string, array<string, array{int, string}>>
     */
    private static function readClassRules(DOMElement $root): array
    {
        $sheets = [];
        $bytes = 0;

        foreach ($root->getElementsByTagNameNS(self::SVG, 'style') as $child) {
            if (
                $child->parentNode === $root
                && !$child->hasAttribute('media')
                && in_array(strtolower($child->getAttribute('type')), ['', 'text/css'], true)
            ) {
                $sheet = '';

                foreach ($child->childNodes as $text) {
                    if ($text instanceof DOMText) {
                        $sheet .= $text->data;
                    }
                }

                $bytes += strlen($sheet);

                $sheets[] = $sheet;
            }
        }

        if ($bytes > self::MAX_STYLE_BYTES) {
            return [];
        }

        $rules = [];
        $selectors = 0;

        foreach ($sheets as $sheet) {
            if (!self::readStyleSheet($sheet, $rules, $selectors)) {
                return [];
            }
        }

        return $rules;
    }

    /**
     * Adds the declarations of a rule whose selector is one class or a list of classes.
     *
     * Any other rule contributes nothing, and so does a declaration that {@see StaticIconPolicy::allowsDeclaration()}
     * rejects. A later declaration of a property in the same rule overrides an earlier one, and a later rule for the
     * same class overrides an earlier one.
     *
     * @param string $prelude Selector text before the block.
     * @param string $block Declarations between the braces.
     * @param array $rules Class rules read so far.
     * @param int $selectors Number of class selectors read so far.
     *
     * @phpstan-param array<string, array<string, array{int, string}>> $rules
     *
     * @return bool `false` if the class selectors exceed {@see MAX_CLASS_SELECTORS}, `true` otherwise.
     */
    private static function readRule(string $prelude, string $block, array &$rules, int &$selectors): bool
    {
        if (
            str_contains($block, '{')
            || preg_match(
                '~\A[ \t\r\n]*+\.-?+[_a-zA-Z][_a-zA-Z0-9-]*+(?:[ \t\r\n]*+,[ \t\r\n]*+\.-?+[_a-zA-Z][_a-zA-Z0-9-]*+)*+[ \t\r\n]*+\z~',
                $prelude,
            ) !== 1
        ) {
            return true;
        }

        $declarations = [];

        foreach (self::declarations($block) as $declaration) {
            $parts = explode(':', $declaration, 2);
            $property = strtolower(trim($parts[0], Geometry::WHITESPACE));
            $value = trim($parts[1] ?? '', Geometry::WHITESPACE);

            if (StaticIconPolicy::allowsDeclaration($property, $value)) {
                $declarations[$property] = $value;
            }
        }

        foreach (explode(',', $prelude) as $selector) {
            if (++$selectors > self::MAX_CLASS_SELECTORS) {
                return false;
            }

            // The selector is a dot and a class name, with optional whitespace around it.
            $class = substr(trim($selector, Geometry::WHITESPACE), 1);

            foreach ($declarations as $property => $value) {
                $rules[$class][$property] = [$selectors, $value];
            }
        }

        return true;
    }

    /**
     * Adds the class rules of one stylesheet.
     *
     * Comments are skipped and strings are read as empty strings. At-rules, nested blocks and rules after an
     * unterminated block contribute nothing, and so does a stylesheet that contains a backslash, which can escape a
     * delimiter.
     *
     * @param string $sheet Text of a `style` element.
     * @param array $rules Class rules read so far.
     * @param int $selectors Number of class selectors read so far.
     *
     * @phpstan-param array<string, array<string, array{int, string}>> $rules
     *
     * @return bool `false` if the class selectors exceed {@see MAX_CLASS_SELECTORS}, `true` otherwise.
     */
    private static function readStyleSheet(string $sheet, array &$rules, int &$selectors): bool
    {
        if (str_contains($sheet, '\\')) {
            return true;
        }

        // A stylesheet that exhausts the PCRE limits contributes nothing.
        $sheet = preg_replace_callback(
            '~/\*.*?(?:\*/|\z)|"[^"]*+"|\'[^\']*+\'~s',
            static fn(array $match): string => str_starts_with($match[0], '/') ? ' ' : '""',
            $sheet,
        ) ?? '';

        $length = strlen($sheet);
        $offset = strspn($sheet, Geometry::WHITESPACE);

        while ($offset < $length) {
            // An at-rule can end at a semicolon; any other rule extends to the end of its block.
            $end = $offset + strcspn($sheet, $sheet[$offset] === '@' ? '{;' : '{', $offset);

            if (($sheet[$end] ?? '') === ';') {
                $close = $end;
            } else {
                $close = self::blockEnd($sheet, $end);

                if ($close === null) {
                    return true;
                }

                $prelude = substr($sheet, $offset, $end - $offset);

                if (!self::readRule($prelude, substr($sheet, $end + 1, $close - $end - 1), $rules, $selectors)) {
                    return false;
                }
            }

            $offset = $close + 1 + strspn($sheet, Geometry::WHITESPACE, $close + 1);
        }

        return true;
    }

    /**
     * Resolves the class names of an element into presentation values.
     *
     * Unknown class names are ignored, and an element with more than {@see MAX_CLASS_TOKENS} class names resolves
     * none. When several of the element's classes declare a property, the rule that comes later in the stylesheets
     * wins, whatever the order of the names.
     *
     * @param string $classes Value of the element's `class` attribute.
     * @param array $rules Class rules from {@see readClassRules()}.
     *
     * @phpstan-param array<string, array<string, array{int, string}>> $rules
     *
     * @return array Presentation values keyed by property.
     *
     * @phpstan-return array<string, string>
     */
    private static function resolveClasses(string $classes, array $rules): array
    {
        $names = preg_split('~[ \t\r\n]++~', $classes, flags: PREG_SPLIT_NO_EMPTY);

        if ($names === false || count($names) > self::MAX_CLASS_TOKENS) {
            return [];
        }

        $winners = [];

        foreach ($names as $name) {
            foreach ($rules[$name] ?? [] as $property => $declaration) {
                // Declarations compare by selector position first, so the later rule wins.
                $winners[$property] = max($winners[$property] ?? $declaration, $declaration);
            }
        }

        return array_map(static fn(array $declaration): string => $declaration[1], $winners);
    }
}
