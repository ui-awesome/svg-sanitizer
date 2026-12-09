# Usage examples

This document shows practical, framework-agnostic examples of how to use `Sanitizer`.

`Sanitizer::sanitize()` returns the rewritten icon as a string, or `false` when the document is rejected. Always use the
returned string; never the original input.

## Sanitize an icon read from disk

The caller supplies the bytes and handles file reads and failures.

```php
<?php

declare(strict_types=1);

use uiawesome\svgsanitizer\Sanitizer;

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

use uiawesome\svgsanitizer\Sanitizer;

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

use uiawesome\svgsanitizer\Sanitizer;

$input = '<s:svg xmlns:s="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><s:circle cx="8" cy="8" r="4"/></s:svg>';

echo (new Sanitizer())->sanitize($input);
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><circle cx="8" cy="8" r="4"/></svg>
```

## Handle a rejected document

A DTD, malformed XML, a different encoding, a root outside the SVG namespace, or a document limit violation returns
`false`.

```php
<?php

declare(strict_types=1);

use uiawesome\svgsanitizer\Sanitizer;

$input = '<!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg"/>';

var_dump((new Sanitizer())->sanitize($input));
// bool(false)
```

## Sanitize twice

The result of a successful call is stable: sanitizing it again returns the same bytes.

```php
<?php

declare(strict_types=1);

use uiawesome\svgsanitizer\Sanitizer;

$sanitizer = new Sanitizer();
$input = '<svg xmlns="http://www.w3.org/2000/svg"><title>Map &amp; legend</title><path d="M1 2L3 4"/></svg>';

$first = $sanitizer->sanitize($input);

var_dump($first === $sanitizer->sanitize((string) $first));
// bool(true)
```

[Back to documentation](../README.md#documentation)
