# Usage examples

This document shows practical, framework-agnostic examples of how to use `Sanitizer`.

`Sanitizer::sanitize()` returns the rewritten icon as a string, or `false` when the document is rejected. Always use the
returned string; never the original input.

## Sanitize an icon read from disk

The caller supplies the bytes and handles file reads and failures.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = file_get_contents(__DIR__ . '/icons/map.svg');

if ($input === false) {
    throw new RuntimeException('The icon could not be read.');
}

$icon = (new Sanitizer())->sanitize($input);

if ($icon === false) {
    throw new UnexpectedValueException('The SVG document was rejected.');
}

echo '<span class="icon">' . $icon . '</span>';
```

## Drop scripts, event attributes and external references

Unrecognized elements lose their entire subtree. An unsupported attribute is removed while its element survives.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16">'
    . '<script>alert(1)</script>'
    . '<rect width="4" height="4" onclick="x()" fill="red"/>'
    . '<image href="https://example.com/x.png"/></svg>';

echo (new Sanitizer())->sanitize($input);
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><rect width="4" height="4" fill="red"/></svg>
```

## Accept a root written with a namespace prefix

Accepted prefixed names are re-emitted without the prefix.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = '<s:svg xmlns:s="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><s:circle cx="8" cy="8" r="4"/></s:svg>';

echo (new Sanitizer())->sanitize($input);
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><circle cx="8" cy="8" r="4"/></svg>
```

## Keep the paint of an editor export with class rules

Design tools such as Adobe Illustrator paint shapes through a `<style>` element and `class` attributes. Simple class
rules become presentation attributes, and a rule overrides the presentation attribute of the same name. The stylesheet
and the classes are removed.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16">'
    . '<style type="text/css">.st0{fill:#40B3D8;} .st1{fill-rule:evenodd;clip-rule:evenodd;fill:#F18A2A;}</style>'
    . '<path class="st0" d="M0 0h8v8H0z"/>'
    . '<path class="st1" fill="black" d="M8 8h8v8H8z"/></svg>';

echo (new Sanitizer())->sanitize($input);
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path d="M0 0h8v8H0z" fill="#40B3D8"/><path d="M8 8h8v8H8z" fill-rule="evenodd" clip-rule="evenodd" fill="#F18A2A"/></svg>
```

Only rules whose selector is one class or a list of classes, and only paint, fill, stroke and opacity declarations with
values the attribute grammar accepts, are applied. The README section [Class rules](../README.md#class-rules) lists the
accepted subset and its limits.

## Keep a label written without a namespace

Some icon sets export the label as `<title xmlns="">`. A `title` or `desc` without a namespace inside the root, a group
or a shape is kept as an SVG label with its direct text.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16">'
    . '<title xmlns="">Lantern</title><path d="M1 2L3 4"/></svg>';

echo (new Sanitizer())->sanitize($input);
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><title>Lantern</title><path d="M1 2L3 4"/></svg>
```

## Handle a rejected document

A DTD, malformed XML, a different encoding, a root outside the SVG namespace, or a document limit violation returns
`false`.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$input = '<!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg"/>';

var_dump((new Sanitizer())->sanitize($input));
// bool(false)
```

## Sanitize twice

The result of a successful call is stable: sanitizing it again returns the same bytes.

```php
<?php

declare(strict_types=1);

use uiawesome\svg\sanitizer\Sanitizer;

$sanitizer = new Sanitizer();
$input = '<svg xmlns="http://www.w3.org/2000/svg"><title>Map &amp; legend</title><path d="M1 2L3 4"/></svg>';

$first = $sanitizer->sanitize($input);

var_dump($first === $sanitizer->sanitize((string) $first));
// bool(true)
```

[Back to documentation](../README.md#documentation)
