<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\InlineIconContractTest;
use uiawesome\svg\sanitizer\tests\support\TestCase;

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
        $namespace = TestCase::SVG_NAMESPACE;
        $open = TestCase::SVG_OPEN;

        return [
            'ampersand and quotes in an accessible label' => [
                <<<SVG
                <svg xmlns="{$namespace}" aria-label="Tom &amp; &quot;Jerry&quot; l'été"/>
                SVG,
                <<<SVG
                <svg xmlns="{$namespace}" aria-label="Tom &amp; &quot;Jerry&quot; l'été"/>
                SVG,
            ],
            'carriage return reference in a title' => [
                <<<SVG
                {$open}<title>a&#13;b&#xD;</title></svg>
                SVG,
                <<<SVG
                {$open}<title>a&#13;b&#13;</title></svg>
                SVG,
            ],
            'CDATA section with markup characters' => [
                <<<SVG
                {$open}<title><![CDATA[<b>&"'</b>]]></title></svg>
                SVG,
                <<<SVG
                {$open}<title>&lt;b&gt;&amp;"'&lt;/b&gt;</title></svg>
                SVG,
            ],
            'double quotes in a single-quoted accessible label' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label=\'Say "hi"\'/>',
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" aria-label="Say &quot;hi&quot;"/>',
            ],
            'element with content' => [
                <<<SVG
                {$open}<g><rect/><g/></g></svg>
                SVG,
                <<<SVG
                {$open}<g><rect/><g/></g></svg>
                SVG,
            ],
            'element with only discarded content' => [
                <<<SVG
                {$open}<g><script>alert(1)</script></g><title></title><desc><![CDATA[]]></desc></svg>
                SVG,
                <<<SVG
                {$open}<g/><title/><desc/></svg>
                SVG,
            ],
            'label without a namespace' => [
                <<<SVG
                {$open}<title xmlns="">Mark &amp; sign</title><path d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<title>Mark &amp; sign</title><path d="M0 0"/></svg>
                SVG,
            ],
            'label without a namespace under a prefixed root' => [
                '<s:svg xmlns:s="' . TestCase::SVG_NAMESPACE . '"><title>Mark</title><desc>Sign</desc>'
                . '<path d="M0 0"/></s:svg>',
                <<<SVG
                {$open}<title>Mark</title><desc>Sign</desc></svg>
                SVG,
            ],
            'line break in a source attribute value' => [
                <<<SVG
                {$open}<path d="M0 0\nL1\t1\r\n"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0 L1 1 "/></svg>
                SVG,
            ],
            'markup characters in a description' => [
                <<<SVG
                {$open}<desc>a &amp; b &lt; c &gt; d &quot;q&quot; &apos;s&apos; ]]&gt;</desc></svg>
                SVG,
                <<<SVG
                {$open}<desc>a &amp; b &lt; c &gt; d "q" 's' ]]&gt;</desc></svg>
                SVG,
            ],
            'non-ASCII and astral characters in a title' => [
                <<<SVG
                {$open}<title>Café \u{1D49C} \u{1F600} \u{2028}</title></svg>
                SVG,
                <<<SVG
                {$open}<title>Café \u{1D49C} \u{1F600} \u{2028}</title></svg>
                SVG,
            ],
            'non-ASCII and astral letters in an accessible label' => [
                <<<SVG
                <svg xmlns="{$namespace}" aria-label="\u{CD}cono \u{1D49C}"/>
                SVG,
                <<<SVG
                <svg xmlns="{$namespace}" aria-label="\u{CD}cono \u{1D49C}"/>
                SVG,
            ],
            'tab and line feed in a title' => [
                <<<SVG
                {$open}<title>a\tb\nc&#9;d&#10;e</title></svg>
                SVG,
                <<<SVG
                {$open}<title>a\tb\nc\td\ne</title></svg>
                SVG,
            ],
            'whitespace references around path data' => [
                <<<SVG
                {$open}<path d="&#9;M0 0&#10;&#13;"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="&#9;M0 0&#10;&#13;"/></svg>
                SVG,
            ],
        ];
    }
}
