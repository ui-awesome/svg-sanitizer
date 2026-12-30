<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\benchmarks\tally;

use Tally\Attribute\{Before, DataProvider, MetricTolerance, Warmup};
use Tally\Meter;
use uiawesome\svg\sanitizer\benchmarks\support\{Corpus, FloorTolerance};
use uiawesome\svg\sanitizer\Sanitizer;

use function in_array;

/**
 * Counts the work of {@see Sanitizer::sanitize()} for every document of the shared corpus.
 *
 * Every call sanitizes its own copy of the document from {@see Corpus::unchecked()}, so the count includes the UTF-8
 * check. The copy is made while the meter is paused, so neither its instructions nor its memory count.
 *
 * {@see Corpus} for the documents, the stage each one stresses and the outcome each one must have.
 * {@see FloorTolerance} for the allowed difference: a share of each metric, and for memory at least 8 KiB, which the
 * fixed state of the parser moves in the smallest documents.
 */
#[FloorTolerance]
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
        return $this->sanitize();
    }

    /**
     * Sanitizes the editor export whose stylesheet and classes resolve into presentation attributes.
     *
     * The document carries a stylesheet with class rules on every shape, so reading the rules is a large share of its
     * count; the wider tolerance covers the change that introduced that work.
     *
     * @param string $document Name of the document that {@see prepare()} built.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected.
     */
    #[DataProvider('discardedMarkup')]
    #[MetricTolerance(instructions: 0.15, cycles: 0.25, memory: 1.0, cyclesAtLeast: 2_000)]
    public function benchSanitizeDiscardedMarkup(string $document): string|false
    {
        return $this->sanitize();
    }

    /**
     * Sanitizes the small fixture whose count is dominated by the fixed cost of every call.
     *
     * Looking for the root's stylesheets and building the document are fixed costs, which are a larger share of a
     * document this small; the wider share of instructions and cycles covers them.
     *
     * @param string $document Name of the document that {@see prepare()} built.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected.
     */
    #[DataProvider('harborProof')]
    #[FloorTolerance(instructions: 0.08, cycles: 0.08)]
    public function benchSanitizeHarborProof(string $document): string|false
    {
        return $this->sanitize();
    }

    /**
     * Provides the document made mostly of discarded markup.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function discardedMarkup(): iterable
    {
        yield 'discarded-markup' => ['discarded-markup'];
    }

    /**
     * Provides the documents of the corpus measured with the default tolerance, keyed by name.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        foreach (Corpus::documentNames() as $name) {
            if (!in_array($name, ['discarded-markup', 'harbor-proof'], true)) {
                yield $name => [$name];
            }
        }
    }

    /**
     * Provides the hand-written fixture with foreign markup.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function harborProof(): iterable
    {
        yield 'harbor-proof' => ['harbor-proof'];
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

    /**
     * Sanitizes a fresh copy of the prepared document, made while the meter is paused.
     *
     * @return false|string Rebuilt icon markup, or `false` if the document is rejected.
     */
    private function sanitize(): string|false
    {
        $this->meter->pause();

        $svg = Corpus::unchecked($this->svg);

        $this->meter->resume();

        return $this->sanitizer->sanitize($svg);
    }
}
