<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\tests\provider;

use uiawesome\svgsanitizer\tests\ClassRuleTest;
use uiawesome\svgsanitizer\tests\support\TestCase;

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
            'media attribute' => ['<style media="print">.a{fill:red}</style>'],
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
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\" fill-rule=\"evenodd\" clip-rule=\"nonzero\""
                . ' opacity=".5" fill-opacity="0" stroke-opacity="1" stroke-width="1.5px" stroke-linecap="round"'
                . ' stroke-linejoin="bevel" stroke-miterlimit="4" stroke-dasharray="2 1" stroke-dashoffset="-1"'
                . ' vector-effect="non-scaling-stroke"/></svg>',
            ],
            'at-rule statement after a rule' => [
                "{$open}<style>.b{stroke:navy} @import \"theme.css\"; .a{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\"/></svg>",
            ],
            'at-rule statement before the rule' => [
                "{$open}<style> @import \"theme.css\"; .a{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'backslash in another style element' => [
                "{$open}<style>.a{fill:red}</style><style>.b{content:\"\\\"\"}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'braces and semicolons inside strings' => [
                "{$open}<style>.b{content:\"}{\"}.a{font-family:'Sans;Serif';fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'CDATA section in the style element' => [
                "{$open}<style><![CDATA[.a{fill:red}]]></style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'class list with unknown names' => [
                "{$open}<style>.a{fill:red}</style><path class=\"x a y\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'class name with a hyphen and an underscore' => [
                "{$open}<style>.-cls_1-a{fill:red}</style><path class=\"-cls_1-a\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'class on a group' => [
                "{$open}<style>.a{stroke:navy;stroke-width:2}</style><g class=\"a\"><path d=\"M0 0\"/></g></svg>",
                "{$open}<g stroke=\"navy\" stroke-width=\"2\"><path d=\"M0 0\"/></g></svg>",
            ],
            'class on a label' => [
                "{$open}<style>.a{fill:red}</style><title class=\"a\">Map</title></svg>",
                "{$open}<title>Map</title></svg>",
            ],
            'class on the root' => [
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" class="a"><style>.a{fill:red}</style></svg>',
                '<svg xmlns="' . TestCase::SVG_NAMESPACE . '" fill="red"/>',
            ],
            'classes combine their properties' => [
                "{$open}<style>.a{fill:red}.b{stroke:navy}</style><path class=\"a b\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\"/></svg>",
            ],
            'comment between the selector and the block' => [
                "{$open}<style>.a/* note */{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'comment inside a property name' => [
                "{$open}<style>.a{fi/**/ll:red;stroke:navy}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'comment that hides a rule' => [
                "{$open}<style>/* .a{fill:blue} */.a{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'declaration after a rejected one' => [
                "{$open}<style>.a{fill:url(#paint);stroke:navy}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'declaration without a value' => [
                "{$open}<style>.a{fill:;fill-rule}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\"/></svg>",
            ],
            'duplicate class name on the element' => [
                "{$open}<style>.a{fill:red}</style><path class=\"a a\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'later declaration in the same rule' => [
                "{$open}<style>.a{fill:red;fill:blue}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"blue\"/></svg>",
            ],
            'later rejected declaration keeps the earlier one' => [
                "{$open}<style>.a{fill:red;fill:url(#paint)}.a{fill:rgb(0,0,0)}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'later rule for the same class' => [
                "{$open}<style>.a{fill:red}.a{fill:blue}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"blue\"/></svg>",
            ],
            'later rule wins over the order of class names' => [
                "{$open}<style>.a{fill:red}.b{fill:blue}</style><path class=\"b a\" d=\"M0 0\"/>"
                . '<path class="a b" d="M1 1"/></svg>',
                "{$open}<path d=\"M0 0\" fill=\"blue\"/><path d=\"M1 1\" fill=\"blue\"/></svg>",
            ],
            'later style element' => [
                "{$open}<style>.a{fill:red;stroke:navy}</style><style>.a{fill:blue}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"blue\" stroke=\"navy\"/></svg>",
            ],
            'line break inside a dash array' => [
                "{$open}<style>.a{stroke-dasharray:2\n\t1}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" stroke-dasharray=\"2&#10;&#9;1\"/></svg>",
            ],
            'nested style element text' => [
                "{$open}<style>.a{fill:red}<g>.a{fill:blue}</g></style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'other attributes beside the class' => [
                "{$open}<style>.a{fill:red}</style><path stroke=\"navy\" class=\"a\" d=\"M0 0\"/></svg>",
                "{$open}<path stroke=\"navy\" d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'prefixed style element in the SVG namespace' => [
                '<s:svg xmlns:s="' . TestCase::SVG_NAMESPACE . '"><s:style>.a{fill:red}</s:style>'
                . '<s:path class="a" d="M0 0"/></s:svg>',
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'rule after an at-rule block' => [
                "{$open}<style>@media print{.a{fill:blue}}.a{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'rule overrides a presentation attribute' => [
                "{$open}<style>.a{fill:red}</style><path fill=\"blue\" class=\"a\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'rule replaces a rejected presentation attribute' => [
                "{$open}<style>.a{fill:red}</style><path fill=\"url(#paint)\" class=\"a\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'rule after an unterminated comment' => [
                "{$open}<style>.a{fill:red}/* .a{fill:blue}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'selector list' => [
                "{$open}<style>.a , .b,.c{fill:red}</style><rect class=\"b\"/><rect class=\"c\"/></svg>",
                "{$open}<rect fill=\"red\"/><rect fill=\"red\"/></svg>",
            ],
            'style element after the styled element' => [
                "{$open}{$path}<style>.a{fill:red}</style></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'text split by a comment and a CDATA section' => [
                "{$open}<style>.a{fi<!-- note -->ll:red}<![CDATA[.b{stroke:navy}]]></style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\"/></svg>",
            ],
            'semicolon after a closing character without an opening one' => [
                "{$open}<style>.a{--u:);fill:red}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'semicolon after a closing character of another kind' => [
                "{$open}<style>.a{--u:(];fill:red;stroke:navy}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\" stroke=\"navy\"/></svg>",
            ],
            'semicolon after a parenthesized value' => [
                "{$open}<style>.a{fill:rgb(0,0,0);stroke:navy}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path fill=\"blue\" d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'semicolons inside an unclosed parenthesis' => [
                "{$open}<style>.a{stroke:navy;--u:(;fill:red}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path fill=\"blue\" d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'semicolons inside nested parentheses' => [
                "{$open}<style>.a{--u:((;);fill:red;);stroke:navy}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path fill=\"blue\" d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'semicolons inside parentheses' => [
                "{$open}<style>.a{--u:(;fill:red;);stroke:navy}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path fill=\"blue\" d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'semicolons inside square brackets' => [
                "{$open}<style>.a{--u:[;fill:red;];stroke:navy}</style><path class=\"a\" fill=\"blue\" d=\"M0 0\"/></svg>",
                "{$open}<path fill=\"blue\" d=\"M0 0\" stroke=\"navy\"/></svg>",
            ],
            'type attribute in upper case' => [
                "{$open}<style type=\"TEXT/CSS\">.a{fill:red}</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'unterminated block in another style element' => [
                "{$open}<style>.a{fill:red}</style><style>.b{stroke:navy</style>{$path}</svg>",
                "{$open}<path d=\"M0 0\" fill=\"red\"/></svg>",
            ],
            'whitespace and property case' => [
                "{$open}<style>\n\t.a {\n\t\tFILL : Red ;\n\t}\n</style><path class=\" a\t\" d=\"M0 0\"/></svg>",
                "{$open}<path d=\"M0 0\" fill=\"Red\"/></svg>",
            ],
        ];
    }
}
