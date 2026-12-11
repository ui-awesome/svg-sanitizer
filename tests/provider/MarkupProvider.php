<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\tests\provider;

use uiawesome\svgsanitizer\tests\InlineIconContractTest;
use uiawesome\svgsanitizer\tests\support\TestCase;

/**
 * Data provider for {@see InlineIconContractTest} test cases.
 */
final class MarkupProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function serializedIcons(): array
    {
        $open = TestCase::SVG_OPEN;

        return [
            'ampersand and quotes in an accessible label' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label="Tom &amp; &quot;Jerry&quot; l\'été"/>',
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label="Tom &amp; &quot;Jerry&quot; l\'été"/>',
            ],
            'carriage return reference in a title' => [
                "{$open}<title>a&#13;b&#xD;</title></svg>",
                "{$open}<title>a&#13;b&#13;</title></svg>",
            ],
            'CDATA section with markup characters' => [
                "{$open}<title><![CDATA[<b>&\"'</b>]]></title></svg>",
                "{$open}<title>&lt;b&gt;&amp;\"'&lt;/b&gt;</title></svg>",
            ],
            'double quotes in a single-quoted accessible label' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label=\'Say "hi"\'/>',
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label="Say &quot;hi&quot;"/>',
            ],
            'element with content' => [
                "{$open}<g><rect/><g/></g></svg>",
                "{$open}<g><rect/><g/></g></svg>",
            ],
            'element with only discarded content' => [
                "{$open}<g><script>alert(1)</script></g><title></title><desc><![CDATA[]]></desc></svg>",
                "{$open}<g/><title/><desc/></svg>",
            ],
            'label without a namespace' => [
                "{$open}<title xmlns=\"\">Mark &amp; sign</title><path d=\"M0 0\"/></svg>",
                "{$open}<title>Mark &amp; sign</title><path d=\"M0 0\"/></svg>",
            ],
            'label without a namespace under a prefixed root' => [
                '<s:svg xmlns:s="' . TestCase::SVG_NAMESPACE . '"><title>Mark</title><desc>Sign</desc>'
                . '<path d="M0 0"/></s:svg>',
                "{$open}<title>Mark</title><desc>Sign</desc></svg>",
            ],
            'line break in a source attribute value' => [
                "{$open}<path d=\"M0 0\nL1\t1\r\n\"/></svg>",
                "{$open}<path d=\"M0 0 L1 1 \"/></svg>",
            ],
            'markup characters in a description' => [
                "{$open}<desc>a &amp; b &lt; c &gt; d &quot;q&quot; &apos;s&apos; ]]&gt;</desc></svg>",
                "{$open}<desc>a &amp; b &lt; c &gt; d \"q\" 's' ]]&gt;</desc></svg>",
            ],
            'non-ASCII and astral characters in a title' => [
                "{$open}<title>Café \u{1D49C} \u{1F600} \u{2028}</title></svg>",
                "{$open}<title>Café \u{1D49C} \u{1F600} \u{2028}</title></svg>",
            ],
            'non-ASCII and astral letters in an accessible label' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . "\" aria-label=\"\u{CD}cono \u{1D49C}\"/>",
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . "\" aria-label=\"\u{CD}cono \u{1D49C}\"/>",
            ],
            'tab and line feed in a title' => [
                "{$open}<title>a\tb\nc&#9;d&#10;e</title></svg>",
                "{$open}<title>a\tb\nc\td\ne</title></svg>",
            ],
            'whitespace references around path data' => [
                "{$open}<path d=\"&#9;M0 0&#10;&#13;\"/></svg>",
                "{$open}<path d=\"&#9;M0 0&#10;&#13;\"/></svg>",
            ],
        ];
    }
}
