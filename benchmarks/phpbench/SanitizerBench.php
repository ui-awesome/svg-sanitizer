<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\benchmarks\phpbench;

use Generator;
use PhpBench\Attributes\{Assert, BeforeMethods, Iterations, ParamProviders, Revs, Warmup};
use uiawesome\svg\sanitizer\benchmarks\support\Corpus;
use uiawesome\svg\sanitizer\Sanitizer;

use function array_diff;

/**
 * Measures the wall time of {@see Sanitizer::sanitize()} for every document of the shared corpus.
 *
 * Documents of several kilobytes and more run with fewer revolutions, so that each iteration takes a comparable time.
 * Every revolution sanitizes its own copy of the document from {@see Corpus::unchecked()}, so the time includes the
 * UTF-8 check and one copy of the bytes, the same in every run. The assertions compare a run with a stored baseline
 * (`--ref`) and pass when there is none.
 *
 * {@see Corpus} for the documents, the stage each one stresses and the outcome each one must have.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class SanitizerBench
{
    /**
     * Documents of several kilobytes and more, which take about a millisecond or more per call.
     */
    private const array LARGE = [
        'attribute-heavy',
        'discarded-markup',
        'large-document',
        'long-path-data',
        'medium-icon',
        'rejected-element-limit',
    ];

    /**
     * Sanitizer under measurement, built once so that its construction stays out of the measured region.
     */
    private readonly Sanitizer $sanitizer;

    /**
     * Document that {@see prepare()} built.
     */
    private string $svg = '';

    /**
     * Creates the sanitizer that every subject reuses.
     */
    public function __construct()
    {
        $this->sanitizer = new Sanitizer();
    }

    /**
     * Sanitizes a document that takes about a millisecond or more per call.
     */
    #[ParamProviders('provideLargeDocuments')]
    #[Revs(10)]
    public function benchSanitizeLarge(): void
    {
        $this->sanitizer->sanitize(Corpus::unchecked($this->svg));
    }

    /**
     * Sanitizes a document that takes well under a millisecond per call.
     */
    #[ParamProviders('provideSmallDocuments')]
    #[Revs(200)]
    public function benchSanitizeSmall(): void
    {
        $this->sanitizer->sanitize(Corpus::unchecked($this->svg));
    }

    /**
     * Builds the document outside the measured region and checks that it takes the intended branch.
     *
     * @param array{document: string} $params Parameter set of the subject.
     */
    public function prepare(array $params): void
    {
        $this->svg = Corpus::document($params['document']);

        Corpus::verify($params['document'], $this->svg);
    }

    /**
     * Provides the documents listed in {@see LARGE}, keyed by name.
     *
     * @phpstan-return Generator<string, array{document: string}>
     */
    public function provideLargeDocuments(): Generator
    {
        foreach (self::LARGE as $name) {
            yield $name => ['document' => $name];
        }
    }

    /**
     * Provides every document that {@see LARGE} does not list, keyed by name.
     *
     * @phpstan-return Generator<string, array{document: string}>
     */
    public function provideSmallDocuments(): Generator
    {
        foreach (array_diff(Corpus::documentNames(), self::LARGE) as $name) {
            yield $name => ['document' => $name];
        }
    }
}
