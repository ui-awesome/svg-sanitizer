# Installation

SVG Sanitizer is framework-independent and requires PHP `8.4` or newer with the `dom` and `libxml` extensions.

```bash
composer require ui-awesome/svg-sanitizer:^0.3
```

The package has no other runtime dependencies. No Yii framework, frontend build, JavaScript assets, or service
configuration is required.

Load the application's Composer autoloader and call `Sanitizer::sanitize()`.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use uiawesome\svg\sanitizer\Sanitizer;

$icon = (new Sanitizer())->sanitize(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path d="M1 2L3 4"/></svg>',
);

echo $icon;
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path d="M1 2L3 4"/></svg>
```

Consult [usage examples](examples.md) and [testing](testing.md) for the next steps.

[Back to documentation](../README.md#documentation)
