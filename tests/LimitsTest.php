<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use DOMElement;
use PHPUnit\Framework\Attributes\{Group, TestWith};
use uiawesome\svg\sanitizer\Sanitizer;
use uiawesome\svg\sanitizer\tests\support\TestCase;

use function strlen;

/**
 * Contract tests for the document and value budgets enforced by {@see Sanitizer}.
 */
#[Group('svg-sanitizer')]
final class LimitsTest extends TestCase
{
    /**
     * Documented input and output budget, written out so that a changed limit fails these tests.
     */
    private const int MAX_BYTES = 262_144;

    public function testAttributeBudgetCountsNamespaceDeclarations(): void
    {
        $attributes = ' xmlns="' . self::SVG_NAMESPACE . '"';

        for ($i = 1; $i <= 63; ++$i) {
            $attributes .= " xmlns:n{$i}=\"urn:example:{$i}\"";
        }

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize("<svg{$attributes}/>"),
            'Exactly 64 declarations must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize("<svg{$attributes} xmlns:extra=\"urn:example:extra\"/>"),
            'An extra namespace binding must exceed the attribute budget.',
        );
    }

    public function testAttributeBudgetIncludesValuesDiscardedWithTheirElement(): void
    {
        $attributes = '';

        for ($i = 0; $i < 64; ++$i) {
            $attributes .= " data-{$i}=\"\"";
        }

        $prefix = self::SVG_OPEN . '<unknown><g' . $attributes;
        $suffix = '/></unknown></svg>';

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize("{$prefix}{$suffix}"),
            'Exactly 64 attributes on a child must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize("{$prefix} extra=\"\"{$suffix}"),
            'An extra discarded attribute must exceed the per-element budget.',
        );
    }

    public function testClassRulesCannotGrowTheMarkupBeyondTheLimit(): void
    {
        // Each path adds a 60 KiB dash array, so 4,000 of them would write about 240 MiB without the output limit.
        $dashes = '1' . str_repeat(' ', 60_000) . '2';
        $svg = self::SVG_OPEN . "<style>.a{stroke-dasharray:{$dashes}}</style>"
            . str_repeat('<path class="a" d="M0 0"/>', 4_000) . '</svg>';

        $sanitizer = new Sanitizer();

        memory_reset_peak_usage();

        $before = memory_get_usage();

        self::assertFalse(
            $sanitizer->sanitize($svg),
            'Markup over the limit must reject the document.',
        );
        self::assertLessThan(
            8 * 1_048_576,
            memory_get_peak_usage() - $before,
            'The markup must stop growing once it exceeds the limit.',
        );
        self::assertIsString(
            $sanitizer->sanitize(str_replace('<path class="a" d="M0 0"/>', '<path d="M0 0"/>', $svg)),
            'The same document without classes must fit.',
        );
    }

    public function testClassSelectorBudgetCountsEveryStyleElement(): void
    {
        $selectors = [];

        for ($i = 1; $i < 1_023; ++$i) {
            $selectors[] = ".s{$i}";
        }

        $prefix = self::SVG_OPEN . '<style>.a{fill:red}</style><style>' . implode(',', $selectors);
        $suffix = '{stroke:navy}</style><path class="a" d="M0 0"/></svg>';

        $sanitizer = new Sanitizer();

        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0" fill="red"/></svg>',
            $sanitizer->sanitize("{$prefix},.s1023{$suffix}"),
            'Exactly 1,024 class selectors must apply.',
        );
        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0"/></svg>',
            $sanitizer->sanitize("{$prefix},.s1023,.s1024{$suffix}"),
            'An extra selector must disable every class rule.',
        );
    }

    public function testClassTokenBudgetCountsEveryName(): void
    {
        $style = self::SVG_OPEN . '<style>.a{fill:red}</style>';
        $atLimit = "\t a b c d e f g h ";

        $sanitizer = new Sanitizer();

        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0" fill="red"/></svg>',
            $sanitizer->sanitize(
                <<<SVG
                {$style}<path class="{$atLimit}" d="M0 0"/></svg>
                SVG,
            ),
            'Exactly eight class names must resolve.',
        );
        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0"/></svg>',
            $sanitizer->sanitize(
                <<<SVG
                {$style}<path class="{$atLimit}i" d="M0 0"/></svg>
                SVG,
            ),
            'A ninth class name must resolve none.',
        );
    }

    public function testDepthBudgetCountsRemovedAncestors(): void
    {
        $atLimit = self::SVG_OPEN . str_repeat('<unknown>', 30) . '<g/>' . str_repeat('</unknown>', 30) . '</svg>';
        $beyondLimit = self::SVG_OPEN . str_repeat('<unknown>', 31) . '<g/>' . str_repeat('</unknown>', 31) . '</svg>';

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize($atLimit),
            'Exactly 32 element levels must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize($beyondLimit),
            'A leaf at level 33 must exceed the budget.',
        );
    }

    public function testDocumentBudgetCountsElementsInRemovedBranches(): void
    {
        $children = str_repeat('<g/>', 4_094);

        $prefix = self::SVG_OPEN . '<unknown>';
        $suffix = '</unknown></svg>';

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize("{$prefix}{$children}{$suffix}"),
            'Exactly 4,096 elements must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize("{$prefix}{$children}<g/>{$suffix}"),
            'Discarded elements must count toward the document total.',
        );
    }

    public function testInputBudgetIncludesTrailingWhitespace(): void
    {
        $atLimit = str_pad(self::SVG_OPEN . '</svg>', self::MAX_BYTES, ' ');

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize($atLimit),
            'An icon of exactly 256 KiB must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize($atLimit . ' '),
            'One extra input byte must exceed the budget.',
        );
    }

    public function testMarkupBudgetIncludesComments(): void
    {
        $comments = str_repeat('<!---->', 16_382);

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize(self::SVG_OPEN . $comments . '</svg>'),
            'The two root tags and 16,382 comments must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize(self::SVG_OPEN . $comments . '<!----></svg>'),
            'One extra comment must exceed the markup token budget.',
        );
    }

    public function testNamespaceValueBudgetIncludesUnusedDeclarations(): void
    {
        $name = str_pad('https://example.invalid/ns/', 256, 'a');
        $prefix = '<svg xmlns="' . self::SVG_NAMESPACE . '" xmlns:editor="';

        $sanitizer = new Sanitizer();

        self::assertIsString(
            $sanitizer->sanitize("{$prefix}{$name}\"/>"),
            'A 256-byte namespace value must fit.',
        );
        self::assertFalse(
            $sanitizer->sanitize("{$prefix}{$name}a\"/>"),
            'A 257-byte namespace value must exceed the budget even when unused.',
        );
    }

    public function testOutputBudgetIncludesEscapingOfText(): void
    {
        $start = self::SVG_OPEN . '<title>';
        $end = '</title></svg>';

        $available = self::MAX_BYTES - strlen($start . $end);

        $escapedBytes = strlen('&amp;');
        $text = str_repeat('&', intdiv($available, $escapedBytes)) . str_repeat('x', $available % $escapedBytes);

        $input = "{$start}<![CDATA[{$text}";

        $sanitizer = new Sanitizer();

        $output = $sanitizer->sanitize("{$input}]]>{$end}");

        self::assertIsString(
            $output,
            'The serialized icon must fit exactly at the byte limit.',
        );
        self::assertSame(
            self::MAX_BYTES,
            strlen($output),
            'The limit includes escaped text and its enclosing markup.',
        );
        self::assertSame(
            $output,
            $sanitizer->sanitize($output),
            'An icon at the output limit must be reusable.',
        );

        $beyondLimit = "{$input}x]]>{$end}";

        self::assertLessThan(
            self::MAX_BYTES,
            strlen($beyondLimit),
            'The CDATA source must fit the input budget.',
        );
        self::assertFalse(
            $sanitizer->sanitize($beyondLimit),
            'One extra output byte must exceed the budget.',
        );
    }

    public function testStartTagThatExhaustsTheBacktrackLimitIsRejected(): void
    {
        $attributes = '';

        for ($i = 1; $i <= 63; ++$i) {
            $attributes .= " data-{$i}=\"\"";
        }

        $svg = '<svg xmlns="' . self::SVG_NAMESPACE . '"' . $attributes . '/>';

        $sanitizer = new Sanitizer();

        self::assertSame(
            self::SVG_EMPTY,
            $sanitizer->sanitize($svg),
            'The default limit must leave room for 64 attributes.',
        );

        // Matching 64 attributes takes a few hundred backtracking steps, with or without PCRE JIT.
        ini_set('pcre.backtrack_limit', '100');

        try {
            self::assertFalse(
                $sanitizer->sanitize($svg),
                'A start tag that fails to match must reject the document.',
            );
        } finally {
            ini_restore('pcre.backtrack_limit');
        }
    }

    public function testStyleSheetBudgetCountsEveryStyleElement(): void
    {
        $open = self::SVG_OPEN;

        $rule = '.a{fill:red}';

        $comment = '/*' . str_repeat('x', 65_536 - strlen($rule) - 4) . '*/';

        $sanitizer = new Sanitizer();

        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0" fill="red"/></svg>',
            $sanitizer->sanitize(
                <<<SVG
                {$open}<style>{$rule}</style><style>{$comment}</style><path class="a" d="M0 0"/></svg>
                SVG,
            ),
            'Exactly 64 KiB of stylesheets must apply.',
        );
        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0"/></svg>',
            $sanitizer->sanitize(
                <<<SVG
                {$open}<style>{$rule}</style><style>{$comment} </style><path class="a" d="M0 0"/></svg>
                SVG,
            ),
            'One extra byte must disable every class rule.',
        );
    }

    public function testStyleSheetThatExhaustsTheBacktrackLimitContributesNothing(): void
    {
        $svg = self::SVG_OPEN
            . '<style>/*'
            . str_repeat('x', 4_096)
            . '*/.a{fill:red}</style>'
            . '<path class="a" d="M0 0"/></svg>';

        $sanitizer = new Sanitizer();

        self::assertSame(
            self::SVG_OPEN . '<path d="M0 0" fill="red"/></svg>',
            $sanitizer->sanitize($svg),
            'The default limit must leave room for the comment.',
        );

        ini_set('pcre.backtrack_limit', '100');

        try {
            self::assertSame(
                self::SVG_OPEN . '<path d="M0 0"/></svg>',
                $sanitizer->sanitize($svg),
                'A stylesheet that fails to match must add no attribute.',
            );
        } finally {
            ini_restore('pcre.backtrack_limit');
        }
    }

    #[TestWith(['path', 'd', 'M0 0', ' 1 1', 4_095], '4,096 path argument groups')]
    #[TestWith(['g', 'transform', 'scale(1)', ' scale(1)', 7], 'eight transform operations')]
    #[TestWith(['polygon', 'points', '0 0', ' 1 1', 1_023], '1,024 points')]
    #[TestWith(['g', 'stroke-dasharray', '1', ' 1', 31], '32 dash lengths')]
    public function testValueListsStopAtTheirLimits(
        string $element,
        string $attribute,
        string $first,
        string $item,
        int $repetitions,
    ): void {
        $atLimit = $first . str_repeat($item, $repetitions);

        $sanitizer = new Sanitizer();

        self::assertSame(
            $atLimit,
            self::readAttribute($sanitizer, $element, $attribute, $atLimit),
            'A list at its limit must survive.',
        );
        self::assertNull(
            self::readAttribute($sanitizer, $element, $attribute, $atLimit . $item),
            'One extra item must remove the attribute.',
        );
    }

    private static function readAttribute(
        Sanitizer $sanitizer,
        string $element,
        string $attribute,
        string $value,
    ): string|null {
        $root = self::readIcon(
            $sanitizer->sanitize(self::SVG_OPEN . '<' . $element . ' ' . $attribute . '="' . $value . '"/></svg>'),
        );
        $copy = $root->firstElementChild;

        self::assertInstanceOf(
            DOMElement::class,
            $copy,
            'The element must survive without the attribute.',
        );

        return $copy->hasAttribute($attribute)
            ? $copy->getAttribute($attribute)
            : null;
    }
}
