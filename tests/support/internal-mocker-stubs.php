<?php

declare(strict_types=1);

$stubs = require __DIR__ . '/../../vendor/xepozz/internal-mocker/src/stubs.php';

if (is_array($stubs) === false) {
    return [];
}

// The bundled signature has no default for the length, which the two-argument calls omit.
$stubs['substr'] = [
    'signatureArguments' => 'string $string, int $offset, ?int $length = null',
    'arguments' => '$string, $offset, $length',
];

return $stubs;
