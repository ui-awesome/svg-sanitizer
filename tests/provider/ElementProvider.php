<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\ElementTest;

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
            'attributes on a label without a namespace' => [
                '<title xmlns="" class="a" fill="red" xml:lang="en">a</title>',
                '<title>a</title>',
            ],
            'description without a namespace inside a shape' => [
                '<path><desc xmlns="">a</desc></path>',
                '<path><desc>a</desc></path>',
            ],
            'element in another namespace' => [
                '<x:g xmlns:x="urn:example:x"><rect/></x:g>',
                '',
            ],
            'elements inside a label without a namespace' => [
                '<title xmlns="">a<b>c</b><s:g xmlns:s="http://www.w3.org/2000/svg"/><title>d</title>e</title>',
                '<title>ae</title>',
            ],
            'group without a namespace' => [
                '<g xmlns=""><title>a</title><s:rect xmlns:s="http://www.w3.org/2000/svg"/></g>',
                '',
            ],
            'label in another default namespace' => [
                '<title xmlns="urn:example:x">a</title>',
                '',
            ],
            'label without a namespace' => [
                '<title xmlns="">a</title>',
                '<title>a</title>',
            ],
            'label without a namespace inside a discarded element' => [
                '<metadata><title xmlns="">a</title></metadata>',
                '',
            ],
            'prefixed label in another namespace' => [
                '<x:title xmlns:x="urn:example:x">a</x:title><x:desc xmlns:x="urn:example:x">b</x:desc>',
                '',
            ],
            'shape without a namespace' => [
                '<rect xmlns="" width="1"/>',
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
