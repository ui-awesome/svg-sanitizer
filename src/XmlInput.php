<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer;

use function preg_match;
use function str_contains;
use function str_starts_with;
use function strcasecmp;
use function strcspn;
use function strlen;
use function strpos;
use function substr;
use function substr_compare;

/**
 * Bounds the work of untrusted bytes before they reach the XML parser, including branches the builder discards.
 *
 * A single forward pass counts markup the way the XML parser will see it: quoted attribute values, comments, CDATA
 * sections and processing instructions are skipped as data, and any other `<!` declaration, such as a DTD, is
 * rejected. The pass is a pre-filter for resource limits, not a validator: the XML parser still checks the grammar.
 *
 * @see https://www.w3.org/TR/xml/
 * @see https://www.w3.org/TR/xml-names/
 */
final class XmlInput
{
    /**
     * Maximum byte length of an input document; the sanitizer applies the same limit to its output.
     */
    public const int MAX_BYTES = 262_144;
    /**
     * Accepted XML declaration at the current offset: version 1.0, optional UTF-8 encoding and optional standalone
     * declaration. None of its parts can contain `?>`, so a match ends at the first `?>`.
     *
     * @see https://www.w3.org/TR/xml/#NT-XMLDecl
     */
    private const string DECLARATION = <<<'REGEX'
        ~\G<\?xml
        [ \t\r\n]+ version [ \t\r\n]* = [ \t\r\n]* (["']) 1\.0 \1
        (?: [ \t\r\n]+ encoding [ \t\r\n]* = [ \t\r\n]* (["']) (?i:UTF-8) \2 )?
        (?: [ \t\r\n]+ standalone [ \t\r\n]* = [ \t\r\n]* (["']) (?:yes|no) \3 )?
        [ \t\r\n]* \?>
        ~x
        REGEX;
    /**
     * Maximum element depth, including the root.
     */
    private const int MAX_DEPTH = 32;
    /**
     * Maximum number of elements, including discarded subtrees.
     */
    private const int MAX_ELEMENTS = 4_096;
    /**
     * Maximum number of markup tokens: start and end tags, comments, CDATA sections and processing instructions.
     */
    private const int MAX_MARKUP_TOKENS = 16_384;
    /**
     * @var array<string, string> Terminators of the `<!` constructs that may reach the XML parser, keyed by opening.
     */
    private const array SECTIONS = ['<!--' => '-->', '<![CDATA[' => ']]>'];
    /**
     * Start tag at the current offset, with at most 64 attributes, including namespace declarations, and at most 256
     * bytes in a namespace declaration value.
     *
     * Delimiters inside quoted values are data, and a quoted value cannot contain `<`. Possessive quantifiers keep the
     * match linear, and a tag that does not match, or that exhausts the PCRE limits, is rejected. The XML parser checks
     * the rest of the grammar.
     */
    private const string START_TAG = <<<'REGEX'
        ~\G
        <[^ \t\r\n/<>]*+                                    # element name
        (?:
            [ \t\r\n]*+
            (?:
                (?!xmlns(?::|(?![^ \t\r\n/<>="'])))         # attribute other than a namespace declaration
                [^ \t\r\n/<>="']++ [ \t\r\n]*+ = [ \t\r\n]*+
                (?:"[^"<]*+"|'[^'<]*+')
            |
                xmlns(?::[^ \t\r\n/<>="']*+)?               # namespace declaration
                [ \t\r\n]*+ = [ \t\r\n]*+
                (?:"[^"<]{0,256}+"|'[^'<]{0,256}+')         # value of at most 256 bytes
            )
        ){0,64}+                                            # at most 64 attributes
        [ \t\r\n]*+ (/?) >                                  # group 1 is `/` in a self-closing tag
        ~x
        REGEX;
    /**
     * Bytes that end a processing instruction target: XML whitespace and `?`.
     *
     * @see https://www.w3.org/TR/xml/#NT-S
     */
    private const string TARGET_END = " \t\r\n?";

    /**
     * Validates that a document is non-empty UTF-8 without NUL bytes and that its markup stays within the limits.
     *
     * The limits are 256 KiB of input, 4,096 elements, a depth of 32, 64 attributes per element, 256 bytes per
     * namespace declaration value and 16,384 markup tokens. A UTF-8 byte order mark may precede the document, and an
     * XML declaration is accepted only at its start. A start tag that exhausts `pcre.backtrack_limit` is rejected; 64
     * attributes need a limit of at most 400, far below the default of 1,000,000.
     *
     * @param string $xml Untrusted document bytes.
     *
     * @phpstan-assert-if-true non-empty-string $xml
     *
     * @return bool `true` if the document may be handed to the XML parser, `false` otherwise.
     */
    public static function accepts(string $xml): bool
    {
        // An empty document has no element, so the scan below rejects it.
        if (strlen($xml) > self::MAX_BYTES || str_contains($xml, "\0") || preg_match('//u', $xml) !== 1) {
            return false;
        }

        $begin = str_starts_with($xml, "\xEF\xBB\xBF") ? 3 : 0;

        $offset = $begin;
        $elements = $depth = $tokens = 0;

        // Each construct is scanned up to its last delimiter, which contains no `<`, and the search resumes there.
        while (($open = strpos($xml, '<', $offset)) !== false) {
            if (++$tokens > self::MAX_MARKUP_TOKENS) {
                return false;
            }

            // A `<` at the end of the input reads as a start tag without a name, which the tag scan rejects.
            $next = $xml[$open + 1] ?? '';

            if ($next === '!' || $next === '?') {
                $offset = self::skipSpecial($xml, $open, $begin);
            } elseif ($next === '/') {
                $offset = $open + 2 + strcspn($xml, '<>', $open + 2);

                if (($xml[$offset] ?? '') !== '>' || --$depth < 0) {
                    return false;
                }
            } else {
                if (
                    ++$elements > self::MAX_ELEMENTS
                    || ++$depth > self::MAX_DEPTH
                    || preg_match(self::START_TAG, $xml, $tag, 0, $open) !== 1
                ) {
                    return false;
                }

                $offset = $open + strlen($tag[0]);

                if ($tag[1] === '/') {
                    --$depth;
                }
            }

            if ($offset === false) {
                return false;
            }
        }

        return $elements > 0 && $depth === 0;
    }

    /**
     * Skips a comment, CDATA section or processing instruction and rejects every other `<!` or `<?` construct.
     *
     * Only the XML declaration at the start of the document may use the reserved `xml` target. Other processing
     * instructions, including `xml-stylesheet`, pass because the builder discards them.
     *
     * @param string $xml Document bytes.
     * @param int $open Byte offset of the `<` that starts the construct.
     * @param int $begin Byte offset where the document starts, after an optional byte order mark.
     *
     * @return false|int Byte offset of the construct's terminator, or `false` if it is unterminated or not allowed.
     */
    private static function skipSpecial(string $xml, int $open, int $begin): int|false
    {
        if ($xml[$open + 1] === '?') {
            $target = substr($xml, $open + 2, strcspn($xml, self::TARGET_END, $open + 2));

            if (
                strcasecmp($target, 'xml') === 0
                && ($open !== $begin || preg_match(self::DECLARATION, $xml, $match, 0, $open) !== 1)
            ) {
                return false;
            }

            return strpos($xml, '?>', $open + 2);
        }

        foreach (self::SECTIONS as $opening => $terminator) {
            if (substr_compare($xml, $opening, $open, strlen($opening)) === 0) {
                return strpos($xml, $terminator, $open + strlen($opening));
            }
        }

        return false;
    }
}
