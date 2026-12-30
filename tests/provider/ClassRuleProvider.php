<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\ClassRuleTest;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Data provider for {@see ClassRuleTest} test cases.
 */
final class ClassRuleProvider
{
    /**
     * Path with the classes `a` and `b`, which every stylesheet of {@see ignoredStyleSheets()} targets.
     */
    public const string PATH = '<path class="a b" d="M0 0"/>';

    /**
     * @return array<string, array{string}>
     */
    public static function ignoredStyleSheets(): array
    {
        $style = static fn(string $css): string => "<style>{$css}</style>";

        return [
            'at-rule block' => [
                $style('@media screen{.a{fill:red}}'),
            ],
            'backslash elsewhere in the stylesheet' => [
                $style('.a{fill:red}.b{content:"\\""}'),
            ],
            'class name starting with a digit' => [
                $style('.1a{fill:red}'),
            ],
            'class name starting with a hyphen and a digit' => [
                $style('.-1a{fill:red}'),
            ],
            'compound class selector' => [
                $style('.a.b{fill:red}'),
            ],
            'declaration without a colon' => [
                $style('.a{fill red}'),
            ],
            'descendant selector' => [
                $style('.a .b{fill:red}'),
            ],
            'different case in the class name' => [
                $style('.A{fill:red}'),
            ],
            'empty rule' => [
                $style('.a{}'),
            ],
            'escape in the selector' => [
                $style('.\\61{fill:red}'),
            ],
            'geometry and transform declarations' => [
                $style('.a{d:M1 1;transform:scale(2);width:4;display:none}'),
            ],
            'identifier selector' => [
                $style('#a{fill:red}'),
            ],
            'important declaration' => [
                $style('.a{fill:red !important}'),
            ],
            'leading comma in a selector list' => [
                $style(',.a{fill:red}'),
            ],
            'media attribute' => [
                '<style media="print">.a{fill:red}</style>',
            ],
            'missing opening brace' => [
                $style('.a fill:red}'),
            ],
            'nested block' => [
                $style('.a{fill:red;.b{fill:blue}}'),
            ],
            'paint reference' => [
                $style('.a{fill:url(#paint)}'),
            ],
            'pseudo-class' => [
                $style('.a:hover{fill:red}'),
            ],
            'qualified style element in another namespace' => [
                '<x:style xmlns:x="urn:example:x">.a{fill:red}</x:style>',
            ],
            'rgb color function' => [
                $style('.a{fill:rgb(255,0,0)}'),
            ],
            'second colon in a value' => [
                $style('.a{fill:red:blue}'),
            ],
            'selector list with a type selector' => [
                $style('.a,path{fill:red}'),
            ],
            'semicolon inside a selector' => [
                $style('.b;.a{fill:red}'),
            ],
            'space after the dot' => [
                $style('. a{fill:red}'),
            ],
            'stray closing brace before the rule' => [
                $style('}.a{fill:red}'),
            ],
            'style element inside a group' => [
                '<g><style>.a{fill:red}</style></g>',
            ],
            'style element without a namespace' => [
                '<style xmlns="">.a{fill:red}</style>',
            ],
            'trailing comma in a selector list' => [
                $style('.a,{fill:red}'),
            ],
            'type attribute of another language' => [
                '<style type="text/plain">.a{fill:red}</style>',
            ],
            'type selector with a class' => [
                $style('path.a{fill:red}'),
            ],
            'universal selector' => [
                $style('*{fill:red}'),
            ],
            'unterminated block' => [
                $style('.a{fill:red'),
            ],
            'value outside its range' => [
                $style('.a{opacity:1.5;stroke-width:-1}'),
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function resolvedDocuments(): array
    {
        $open = TestCase::SVG_OPEN;
        $path = self::PATH;

        return [
            'all presentation properties' => [
                "{$open}<style>.a{fill:red;stroke:navy;fill-rule:evenodd;clip-rule:nonzero;opacity:.5;fill-opacity:0;"
                . 'stroke-opacity:1;stroke-width:1.5px;stroke-linecap:round;stroke-linejoin:bevel;stroke-miterlimit:4;'
                . "stroke-dasharray:2 1;stroke-dashoffset:-1;vector-effect:non-scaling-stroke}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\" fill-rule=\"evenodd\" clip-rule=\"nonzero\" opacity=\".5\" fill-opacity=\"0\" stroke-opacity=\"1\" stroke-width=\"1.5px\" stroke-linecap=\"round\" stroke-linejoin=\"bevel\" stroke-miterlimit=\"4\" stroke-dasharray=\"2 1\" stroke-dashoffset=\"-1\" vector-effect=\"non-scaling-stroke\"/></svg>",
            ],
            'at-rule statement after a rule' => [
                <<<SVG
                {$open}<style>.b{stroke:navy} @import "theme.css"; .a{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red" stroke="navy"/></svg>
                SVG,
            ],
            'at-rule statement before the rule' => [
                <<<SVG
                {$open}<style> @import "theme.css"; .a{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'backslash in another style element' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><style>.b{content:"\\""}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'braces and semicolons inside strings' => [
                <<<SVG
                {$open}<style>.b{content:"}{"}.a{font-family:'Sans;Serif';fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'CDATA section in the style element' => [
                <<<SVG
                {$open}<style><![CDATA[.a{fill:red}]]></style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'class list with unknown names' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><path class="x a y" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'class name with a hyphen and an underscore' => [
                <<<SVG
                {$open}<style>.-cls_1-a{fill:red}</style><path class="-cls_1-a" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'class on a group' => [
                <<<SVG
                {$open}<style>.a{stroke:navy;stroke-width:2}</style><g class="a"><path d="M0 0"/></g></svg>
                SVG,
                <<<SVG
                {$open}<g stroke="navy" stroke-width="2"><path d="M0 0"/></g></svg>
                SVG,
            ],
            'class on a label' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><title class="a">Map</title></svg>
                SVG,
                <<<SVG
                {$open}<title>Map</title></svg>
                SVG,
            ],
            'class on the root' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" class="a"><style>.a{fill:red}</style></svg>',
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" fill="red"/>',
            ],
            'classes combine their properties' => [
                <<<SVG
                {$open}<style>.a{fill:red}.b{stroke:navy}</style><path class="a b" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red" stroke="navy"/></svg>
                SVG,
            ],
            'comment between the selector and the block' => [
                <<<SVG
                {$open}<style>.a/* note */{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'comment inside a property name' => [
                <<<SVG
                {$open}<style>.a{fi/**/ll:red;stroke:navy}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'comment that hides a rule' => [
                <<<SVG
                {$open}<style>/* .a{fill:blue} */.a{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'declaration after a rejected one' => [
                <<<SVG
                {$open}<style>.a{fill:url(#paint);stroke:navy}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'declaration without a value' => [
                <<<SVG
                {$open}<style>.a{fill:;fill-rule}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0"/></svg>
                SVG,
            ],
            'duplicate class name on the element' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><path class="a a" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'later declaration in the same rule' => [
                <<<SVG
                {$open}<style>.a{fill:red;fill:blue}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="blue"/></svg>
                SVG,
            ],
            'later rejected declaration keeps the earlier one' => [
                <<<SVG
                {$open}<style>.a{fill:red;fill:url(#paint)}.a{fill:rgb(0,0,0)}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'later rule for the same class' => [
                <<<SVG
                {$open}<style>.a{fill:red}.a{fill:blue}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="blue"/></svg>
                SVG,
            ],
            'later rule wins over the order of class names' => [
                $open . '<style>.a{fill:red}.b{fill:blue}</style><path class="b a" d="M0 0"/>'
                . '<path class="a b" d="M1 1"/></svg>',
                <<<SVG
                {$open}<path d="M0 0" fill="blue"/><path d="M1 1" fill="blue"/></svg>
                SVG,
            ],
            'later style element' => [
                <<<SVG
                {$open}<style>.a{fill:red;stroke:navy}</style><style>.a{fill:blue}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="blue" stroke="navy"/></svg>
                SVG,
            ],
            'line break inside a dash array' => [
                <<<SVG
                {$open}<style>.a{stroke-dasharray:2\n\t1}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" stroke-dasharray="2&#10;&#9;1"/></svg>
                SVG,
            ],
            'nested style element text' => [
                <<<SVG
                {$open}<style>.a{fill:red}<g>.a{fill:blue}</g></style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'other attributes beside the class' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><path stroke="navy" class="a" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path stroke="navy" d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'prefixed style element in the SVG namespace' => [
                '<s:svg xmlns:s="' . TestCase::SVG_NAMESPACE . '"><s:style>.a{fill:red}</s:style>'
                . '<s:path class="a" d="M0 0"/></s:svg>',
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'rule after an at-rule block' => [
                <<<SVG
                {$open}<style>@media print{.a{fill:blue}}.a{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'rule overrides a presentation attribute' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><path fill="blue" class="a" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'rule replaces a rejected presentation attribute' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><path fill="url(#paint)" class="a" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'rule after an unterminated comment' => [
                <<<SVG
                {$open}<style>.a{fill:red}/* .a{fill:blue}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'selector list' => [
                <<<SVG
                {$open}<style>.a , .b,.c{fill:red}</style><rect class="b"/><rect class="c"/></svg>
                SVG,
                <<<SVG
                {$open}<rect fill="red"/><rect fill="red"/></svg>
                SVG,
            ],
            'style element after the styled element' => [
                <<<SVG
                {$open}{$path}<style>.a{fill:red}</style></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'text split by a comment and a CDATA section' => [
                <<<SVG
                {$open}<style>.a{fi<!-- note -->ll:red}<![CDATA[.b{stroke:navy}]]></style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red" stroke="navy"/></svg>
                SVG,
            ],
            'semicolon after a closing character without an opening one' => [
                <<<SVG
                {$open}<style>.a{--u:);fill:red}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'semicolon after a closing character of another kind' => [
                <<<SVG
                {$open}<style>.a{--u:(];fill:red;stroke:navy}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red" stroke="navy"/></svg>
                SVG,
            ],
            'semicolon after a parenthesized value' => [
                <<<SVG
                {$open}<style>.a{fill:rgb(0,0,0);stroke:navy}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path fill="blue" d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'semicolons inside an unclosed parenthesis' => [
                <<<SVG
                {$open}<style>.a{stroke:navy;--u:(;fill:red}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path fill="blue" d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'semicolons inside nested parentheses' => [
                <<<SVG
                {$open}<style>.a{--u:((;);fill:red;);stroke:navy}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path fill="blue" d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'semicolons inside parentheses' => [
                <<<SVG
                {$open}<style>.a{--u:(;fill:red;);stroke:navy}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path fill="blue" d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'semicolons inside square brackets' => [
                <<<SVG
                {$open}<style>.a{--u:[;fill:red;];stroke:navy}</style><path class="a" fill="blue" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path fill="blue" d="M0 0" stroke="navy"/></svg>
                SVG,
            ],
            'type attribute in upper case' => [
                <<<SVG
                {$open}<style type="TEXT/CSS">.a{fill:red}</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'unterminated block in another style element' => [
                <<<SVG
                {$open}<style>.a{fill:red}</style><style>.b{stroke:navy</style>{$path}</svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="red"/></svg>
                SVG,
            ],
            'whitespace and property case' => [
                <<<SVG
                {$open}<style>\n\t.a {\n\t\tFILL : Red ;\n\t}\n</style><path class=" a\t" d="M0 0"/></svg>
                SVG,
                <<<SVG
                {$open}<path d="M0 0" fill="Red"/></svg>
                SVG,
            ],
        ];
    }
}
