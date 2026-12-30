<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests;

use DOMDocument;
use ErrorException;
use PHPUnit\Framework\Attributes\{Group, TestWith};
use uiawesome\svg\sanitizer\Sanitizer;
use uiawesome\svg\sanitizer\tests\support\TestCase;

/**
 * Contract tests for {@see Sanitizer} with the caller's libxml error settings.
 *
 * Each test sets the libxml error mode it needs; the mode in effect before the test is restored afterwards.
 */
#[Group('svg-sanitizer')]
final class LibxmlStateTest extends TestCase
{
    private bool $previousMode = false;

    #[TestWith([false, true], 'valid document with buffering disabled')]
    #[TestWith([false, false], 'malformed document with buffering disabled')]
    #[TestWith([true, true], 'valid document with existing caller diagnostics')]
    #[TestWith([true, false], 'malformed document with existing caller diagnostics')]
    public function testProtectsCallerState(bool $bufferErrors, bool $valid): void
    {
        libxml_use_internal_errors($bufferErrors);

        if ($bufferErrors) {
            $caller = new DOMDocument();

            self::assertFalse(
                $caller->loadXML('<notes><label></notes>'),
                'The caller document must be malformed.',
            );
            self::assertNotSame(
                [],
                libxml_get_errors(),
                'The caller diagnostic must be queued before sanitization.',
            );
        }

        $before = libxml_get_errors();

        $content = $valid ? '<g/>' : '<g></circle>';

        $svg = self::SVG_OPEN . $content . '</svg>';

        set_error_handler(
            static function (int $severity, string $message, string $file, int $line): never {
                throw new ErrorException(
                    $message,
                    0,
                    $severity,
                    $file,
                    $line,
                );
            },
        );

        try {
            $result = new Sanitizer()->sanitize($svg);
        } finally {
            restore_error_handler();
        }

        if ($valid) {
            self::assertIsString(
                $result,
                'The caller must receive the valid document.',
            );
        } else {
            self::assertFalse(
                $result,
                'Mismatched closing tags must yield a failure result.',
            );
        }

        self::assertSame(
            $bufferErrors,
            libxml_use_internal_errors(),
            'The caller must retain its error mode.',
        );
        self::assertEquals(
            $before,
            array_slice(libxml_get_errors(), 0, count($before)),
            'Earlier diagnostics must keep their order and details.',
        );
    }

    public function testRepeatedRejectionsLeaveAnInitiallyEmptyBufferEmpty(): void
    {
        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $sanitizer = new Sanitizer();

        $svg = self::SVG_OPEN . '<g></circle></svg>';

        for ($i = 0; $i < 2; ++$i) {
            self::assertFalse(
                $sanitizer->sanitize($svg),
                'Mismatched closing tags must yield a failure result.',
            );
            self::assertSame(
                [],
                libxml_get_errors(),
                'Only this call had diagnostics to clear.',
            );
        }

        self::assertTrue(
            libxml_use_internal_errors(),
            'The caller must retain buffering.',
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousMode = libxml_use_internal_errors();
    }

    protected function tearDown(): void
    {
        libxml_clear_errors();
        libxml_use_internal_errors($this->previousMode);

        parent::tearDown();
    }
}
