<?php

declare(strict_types=1);

namespace uiawesome\svgsanitizer\benchmarks\tally;

use Tally\Attribute\{Before, DataProvider, Warmup};
use Tally\Meter;
use uiawesome\svgsanitizer\benchmarks\support\Corpus;
use uiawesome\svgsanitizer\Sanitizer;

/**
 * Counts the work of {@see Sanitizer::sanitize()} for every document of the shared corpus.
 *
 * Every call sanitizes its own copy of the document from {@see Corpus::unchecked()}, so the count includes the UTF-8
 * check. The copy is made while the meter is paused, so neither its instructions nor its memory count.
 *
 * {@see Corpus} for the documents, the stage each one stresses and the outcome each one must have.
 */
#[Warmup(1)]
final class SanitizerBench
{
    /**
     * Sanitizer under measurement, built once so that its construction stays out of the counted region.
     */
    private readonly Sanitizer $sanitizer;

    /**
     * Document that {@see prepare()} built.
     */
    private string $svg = '';

    /**
     * @param Meter $meter Meter that pauses the count while the document is copied.
     */
    public function __construct(private readonly Meter $meter)
    {
        $this->sanitizer = new Sanitizer();
    }

    /**
     * Sanitizes the document of a case.
     *
     * @param string $document Name of the document that {@see prepare()} built.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected.
     */
    #[DataProvider('documents')]
    public function benchSanitize(string $document): string|false
    {
        $this->meter->pause();

        $svg = Corpus::unchecked($this->svg);

        $this->meter->resume();

        return $this->sanitizer->sanitize($svg);
    }

    /**
     * Provides every document of the corpus, keyed by name.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        foreach (Corpus::documentNames() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Builds the document outside the counted region and checks that it takes the intended branch.
     *
     * @param string $document Name of the document to build.
     */
    #[Before]
    public function prepare(string $document): void
    {
        $this->svg = Corpus::document($document);

        Corpus::verify($document, $this->svg);
    }
}
