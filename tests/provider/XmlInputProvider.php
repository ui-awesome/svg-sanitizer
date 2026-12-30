<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\XmlInputTest;

/**
 * Data provider for {@see XmlInputTest} test cases.
 */
final class XmlInputProvider
{
    /**
     * @return array<string, array{string}>
     */
    public static function accepted(): array
    {
        $namespace = str_repeat('a', 256);
        $longValue = str_repeat('a', 300);
        $attributes = str_repeat(' b=""', 63);

        return [
            'attribute value over the namespace limit' => [
                <<<XML
                <a b="{$longValue}"/>
                XML,
            ],
            'byte order mark and declaration' => [
                "\xEF\xBB\xBF<?xml version='1.0' encoding='utf-8'?><a/>",
            ],
            'CDATA section before an end tag' => [
                '<a><![CDATA[]]></a>',
            ],
            'CDATA section with markup-like text' => [
                '<a><![CDATA[<b><b>]]></a>',
            ],
            'comment before an end tag' => [
                '<a><!----></a>',
            ],
            'comment with markup-like text' => [
                '<a><!--<b><b>--></a>',
            ],
            'declaration with standalone' => [
                '<?xml version="1.0" standalone="no"?><a/>',
            ],
            'default namespace at the limit' => [
                <<<XML
                <a xmlns="{$namespace}"/>
                XML,
            ],
            'delimiters in quoted values' => [
                '<a b="/>" c=\'"=\' d="?>"/>',
            ],
            'elements without names' => [
                '<></>',
            ],
            'end tag with trailing whitespace' => [
                '<a></a >',
            ],
            'mismatched element names' => [
                '<a></b>',
            ],
            'name that only starts like a namespace declaration' => [
                <<<XML
                <a xmlnsx="{$longValue}"/>
                XML,
            ],
            'nested self-closing elements' => [
                '<a><b/><c/></a>',
            ],
            'prefixed namespace at the limit' => [
                <<<XML
                <a xmlns:b="{$namespace}"/>
                XML,
            ],
            'processing instruction before an end tag' => [
                '<a><?pi?></a>',
            ],
            'processing instruction target that starts with the reserved name' => [
                '<?xmlfoo?><a/>',
            ],
            'processing instruction with a question mark as target' => [
                '<a><??></a>',
            ],
            'processing instruction with markup-like text' => [
                '<a><?pi <b><b> ?></a>',
            ],
            'self-closing element with whitespace' => [
                '<a />',
            ],
            'sibling roots' => [
                '<a/><b/>',
            ],
            'single-quoted attribute' => [
                "<a b='1'/>",
            ],
            'single-quoted prefixed namespace at the limit' => [
                "<a xmlns:b='{$namespace}'/>",
            ],
            'sixty-four attributes' => [
                <<<XML
                <a xmlns=""{$attributes}/>
                XML,
            ],
            'stylesheet processing instruction' => [
                '<?xml-stylesheet href="a"?><a/>',
            ],
            'text around the root' => [
                'x<a/>y',
            ],
            'text with a greater-than sign' => [
                '<a>1 > 0</a>',
            ],
            'whitespace around an equals sign' => [
                "<a b\t=\n'1'/>",
            ],
            'XML declaration' => [
                '<?xml version="1.0"?><a/>',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejected(): array
    {
        $overlong = str_repeat('a', 257);
        $attributes = str_repeat(' b=""', 64);

        return [
            'attribute without a name' => [
                '<a ="1"/>',
            ],
            'attribute without a value' => [
                '<a b/>',
            ],
            'attribute without an equals sign' => [
                '<a b c""/>',
            ],
            'comment closed by its own opening dashes' => [
                '<a><!---></a>',
            ],
            'declaration after the root' => [
                '<a/><?xml version="1.0"?>',
            ],
            'declaration after whitespace' => [
                ' <?xml version="1.0"?><a/>',
            ],
            'declaration with an uppercase target' => [
                '<?XML version="1.0"?><a/>',
            ],
            'declaration with another encoding' => [
                '<?xml version="1.0" encoding="UTF-16"?><a/>',
            ],
            'declaration with version 1.1' => [
                '<?xml version="1.1"?><a/>',
            ],
            'declaration without a version' => [
                '<?xml?><a/>',
            ],
            'default namespace over the limit after spaces' => [
                <<<XML
                <a xmlns = "{$overlong}"/>
                XML,
            ],
            'default namespace over the limit' => [
                <<<XML
                <a xmlns="{$overlong}"/>
                XML,
            ],
            'doctype' => [
                '<!DOCTYPE a><a/>',
            ],
            'empty input' => [
                '',
            ],
            'end tag before the start tag' => [
                '</a><a>',
            ],
            'end tag interrupted by a start tag' => [
                '<a></a<b/>',
            ],
            'end tag without an element' => [
                '</a>',
            ],
            'extra end tag' => [
                '<a></a></a>',
            ],
            'input over the byte limit' => [
                str_pad('<a/>', 262_145, ' '),
            ],
            'invalid UTF-8' => [
                "<a>\xFF</a>",
            ],
            'less-than sign in a quoted value' => [
                '<a b="<"/>',
            ],
            'malformed CDATA opening' => [
                '<a><![CDATAx]]></a>',
            ],
            'malformed comment opening' => [
                '<a><!-x--></a>',
            ],
            'mismatched quotes' => [
                <<<XML
                <a b="1'/>
                XML,
            ],
            'NUL byte' => [
                "<a/>\0",
            ],
            'only a comment' => [
                '<!-- a -->',
            ],
            'only a processing instruction' => [
                '<?pi a?>',
            ],
            'only text' => [
                'a',
            ],
            'prefixed namespace over the limit' => [
                <<<XML
                <a xmlns:b="{$overlong}"/>
                XML,
            ],
            'processing instruction without a target' => [
                '<a><?></a>',
            ],
            'single-quoted default namespace over the limit' => [
                "<a xmlns='{$overlong}'/>",
            ],
            'single-quoted prefixed namespace over the limit' => [
                "<a xmlns:b='{$overlong}'/>",
            ],
            'sixty-five attributes' => [
                <<<XML
                <a xmlns=""{$attributes}/>
                XML,
            ],
            'slash separated from the closing bracket' => [
                '<a/ >',
            ],
            'trailing less-than sign' => [
                '<a/><',
            ],
            'unclosed element' => [
                '<a>',
            ],
            'unquoted value between matching bytes' => [
                '<a b=x1x/>',
            ],
            'unquoted value' => [
                '<a b=1/>',
            ],
            'unterminated attribute value' => [
                '<a b="1/>',
            ],
            'unterminated CDATA section' => [
                '<a><![CDATA[</a>',
            ],
            'unterminated comment' => [
                '<a><!--</a>',
            ],
            'unterminated end tag' => [
                '<a></a',
            ],
            'unterminated processing instruction before the root' => [
                '<?pi<a/>',
            ],
            'unterminated processing instruction' => [
                '<a><?pi</a>',
            ],
            'unterminated start tag' => [
                '<a',
            ],
        ];
    }
}
