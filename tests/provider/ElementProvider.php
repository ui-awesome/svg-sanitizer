<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\tests\provider;

use uiawesome\svgsanitizer\tests\ElementTest;

/**
 * Data provider for {@see ElementTest} test cases.
 */
final class ElementProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function nesting(): array
    {
        return [
            'description inside a title' => [
                '<title>a<desc>b</desc></title>',
                '<title>a</title>',
            ],
            'element in another namespace' => [
                '<x:g xmlns:x="urn:example:x"><rect/></x:g>',
                '',
            ],
            'group inside a group' => [
                '<g><g><rect/></g></g>',
                '<g><g><rect/></g></g>',
            ],
            'group inside a shape' => [
                '<path><g/></path>',
                '<path/>',
            ],
            'label inside a group' => [
                '<g><title>a</title><desc>b</desc></g>',
                '<g><title>a</title><desc>b</desc></g>',
            ],
            'label inside a shape' => [
                '<circle><title>a</title></circle>',
                '<circle><title>a</title></circle>',
            ],
            'shape inside a label' => [
                '<desc>a<rect/></desc>',
                '<desc>a</desc>',
            ],
            'shape inside a shape' => [
                '<rect><circle/></rect>',
                '<rect/>',
            ],
            'text inside a group' => [
                '<g>a<rect/></g>',
                '<g><rect/></g>',
            ],
            'text inside a shape' => [
                '<line>a</line>',
                '<line/>',
            ],
            'text inside the root' => [
                'a<g/>b',
                '<g/>',
            ],
            'title inside a title' => [
                '<title><title>a</title>b</title>',
                '<title>b</title>',
            ],
        ];
    }
}
