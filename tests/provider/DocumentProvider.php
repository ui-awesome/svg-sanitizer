<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\SanitizerTest;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Data provider for {@see SanitizerTest} test cases.
 */
final class DocumentProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function equivalentDocuments(): array
    {
        $viewBox = '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" viewBox="0 0 1 1"/>';

        return [
            'single-quoted attributes' => [
                "<svg xmlns='" . TestCase::SVG_NAMESPACE . "' viewBox='0 0 1 1'/>",
                $viewBox,
            ],
            'whitespace around equals signs' => [
                "<svg xmlns = '" . TestCase::SVG_NAMESPACE . "'\n viewBox\t=\t\"0 0 1 1\"/>",
                $viewBox,
            ],
            'whitespace before the closing bracket of a tag' => [
                TestCase::SVG_OPEN . '<rect width="1" /></svg >',
                TestCase::SVG_OPEN . '<rect width="1"/></svg>',
            ],
            'markup-like text in a comment' => [
                TestCase::SVG_OPEN . '<!--<g><g>--><!--a<--></svg>',
                TestCase::SVG_EMPTY,
            ],
            'markup-like text in a processing instruction' => [
                TestCase::SVG_OPEN . '<?pi <g><g> ?><?pi x<?></svg>',
                TestCase::SVG_EMPTY,
            ],
            'markup-like text in a CDATA section' => [
                TestCase::SVG_OPEN . '<title><![CDATA[<g><g>]]><![CDATA[a<]]></title></svg>',
                TestCase::SVG_OPEN . '<title>&lt;g&gt;&lt;g&gt;a&lt;</title></svg>',
            ],
            'quoted delimiters in a discarded attribute' => [
                TestCase::SVG_OPEN . '<g data-x="/>" data-y=\'"?>\'/></svg>',
                TestCase::SVG_OPEN . '<g/></svg>',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidDocuments(): array
    {
        $overlongNamespace = 'urn:' . str_repeat('a', 253);

        return [
            'empty string' => [''],
            'whitespace only' => [" \n\t"],
            'incomplete root' => ['<svg'],
            'multiple roots' => [TestCase::SVG_EMPTY . TestCase::SVG_EMPTY],
            'trailing text' => [TestCase::SVG_EMPTY . 'unfinished'],
            'trailing less-than sign' => [TestCase::SVG_EMPTY . '<'],
            'unterminated end tag' => [TestCase::SVG_OPEN . '</svg'],
            'slash separated from the closing bracket' => [TestCase::SVG_OPEN . '<g/ ></svg>'],
            'case-sensitive root name' => ['<SVG xmlns="' . TestCase::SVG_NAMESPACE . '"/>'],
            'different root name' => ['<image xmlns="' . TestCase::SVG_NAMESPACE . '"/>'],
            'missing namespace' => ['<svg/>'],
            'different namespace' => ['<svg xmlns="urn:example:notes"/>'],
            'different prefixed root namespace' => ['<s:svg xmlns:s="urn:example:notes"/>'],
            'undeclared prefix' => [TestCase::SVG_OPEN . '<f:g/></svg>'],
            'mismatched tags' => [TestCase::SVG_OPEN . '<g></svg>'],
            'default namespace value over 256 bytes' => [
                TestCase::SVG_OPEN . '<g xmlns="' . $overlongNamespace . '"/></svg>',
            ],
            'default namespace value over 256 bytes after spaces' => [
                TestCase::SVG_OPEN . '<g xmlns = "' . $overlongNamespace . '"/></svg>',
            ],
            'doctype without subset' => ['<!DOCTYPE svg>' . TestCase::SVG_EMPTY],
            'doctype with inert subset' => ['<!DOCTYPE svg [<!ELEMENT svg EMPTY>]>' . TestCase::SVG_EMPTY],
            'XML version 1.1' => ['<?xml version="1.1"?>' . TestCase::SVG_EMPTY],
            'declared Latin-1' => ['<?xml version="1.0" encoding="ISO-8859-1"?>' . TestCase::SVG_EMPTY],
            'invalid UTF-8 bytes' => ["<svg xmlns='" . TestCase::SVG_NAMESPACE . "'><title>\xFF</title></svg>"],
            'UTF-16 root bytes' => ["\xFF\xFE<\0s\0v\0g\0/\0>\0"],
            'embedded NUL' => [TestCase::SVG_EMPTY . "\0"],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validXmlPrefixes(): array
    {
        return [
            'no declaration' => [''],
            'UTF-8 BOM' => ["\xEF\xBB\xBF"],
            'version only' => ['<?xml version="1.0"?>'],
            'encoding and standalone' => ["<?xml version='1.0' encoding='utf-8' standalone='yes'?>"],
            'BOM and declaration' => ["\xEF\xBB\xBF" . '<?xml version="1.0" encoding="UTF-8"?>'],
        ];
    }
}
