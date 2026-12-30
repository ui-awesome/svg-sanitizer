<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\benchmarks\support;

use InvalidArgumentException;
use RuntimeException;
use uiawesome\svg\sanitizer\Sanitizer;
use UnexpectedValueException;

use function array_keys;
use function file_get_contents;
use function intdiv;
use function is_file;
use function sprintf;
use function str_repeat;
use function strlen;
use function substr;
use function substr_count;

/**
 * Deterministic documents shared by the Tally and PHPBench suites.
 *
 * Every document is built from fixed arithmetic, without randomness or the clock, so each run measures the same bytes.
 * The benchmarks call only {@see Sanitizer::sanitize()}, the stable entry point, and each document stresses one stage:
 * the input limits, the XML parser, path data, the attribute grammars or the discarding of foreign markup.
 *
 * {@see verify()} checks once per case, outside the measured region and also through `sanitize()` alone, that the
 * document still takes the intended branch: a kept document keeps every attribute, and a rejected document has an
 * accepted control that differs only by the construct that must reject it. {@see unchecked()} gives every measured
 * call its own copy of the document, so that each call pays for the UTF-8 check.
 */
final class Corpus
{
    /**
     * Expected outcome: the sanitizer returns markup.
     */
    private const string KEPT = 'kept';
    /**
     * Expected outcome: the sanitizer keeps every attribute of the input.
     */
    private const string KEPT_ALL = 'kept-all';
    /**
     * Expected outcome: the sanitizer returns markup of at most a quarter of the input bytes.
     */
    private const string MOSTLY_DISCARDED = 'mostly-discarded';
    /**
     * @var array<string, string> Expected outcome of each document, keyed by its name.
     */
    private const array OUTCOMES = [
        'harbor-proof' => self::KEPT,
        'seed-cabinet' => self::KEPT,
        'small-icon' => self::KEPT_ALL,
        'medium-icon' => self::KEPT_ALL,
        'long-path-data' => self::KEPT_ALL,
        'attribute-heavy' => self::KEPT_ALL,
        'large-document' => self::KEPT_ALL,
        'discarded-markup' => self::MOSTLY_DISCARDED,
        'rejected-dtd' => self::REJECTED,
        'rejected-element-limit' => self::REJECTED,
        'rejected-by-parser' => self::REJECTED,
    ];
    /**
     * Expected outcome: the sanitizer returns `false` and accepts the control document.
     */
    private const string REJECTED = 'rejected';

    /**
     * Builds a document of the corpus.
     *
     * @param string $name Document name from {@see documentNames()}.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws RuntimeException if a fixture cannot be read.
     *
     * @return string Document bytes.
     */
    public static function document(string $name): string
    {
        return match ($name) {
            'harbor-proof', 'seed-cabinet' => self::fixture($name),
            'small-icon' => self::smallIcon(),
            'medium-icon' => self::mediumIcon(),
            'long-path-data' => self::longPathData(),
            'attribute-heavy' => self::attributeHeavy(),
            'large-document' => self::largeDocument(),
            'discarded-markup' => self::discardedMarkup(),
            'rejected-dtd' => self::dtdDocument(true),
            'rejected-element-limit' => self::circles(4_096),
            'rejected-by-parser' => self::misnested(),
            default => throw new InvalidArgumentException(sprintf('Unknown document "%s".', $name)),
        };
    }

    /**
     * @return list<string> Names of the documents, in a stable order.
     */
    public static function documentNames(): array
    {
        return array_keys(self::OUTCOMES);
    }

    /**
     * Returns a copy of a document that no UTF-8 check has seen.
     *
     * A successful UTF-8 check by PCRE marks the string instance, and later checks of that instance return at once. A
     * benchmark that passed the same instance to every call would measure the check only once, so each measured call
     * gets a fresh copy. Writing a byte back makes the copy; concatenation, `str_repeat()` and `substr()` can return
     * the same instance or keep the mark.
     *
     * @param string $svg Document bytes from {@see document()}; never empty.
     *
     * @return string Copy with the same bytes.
     */
    public static function unchecked(string $svg): string
    {
        $copy = $svg;
        $copy[0] = $svg[0];

        return $copy;
    }

    /**
     * Checks that the sanitizer takes the branch the document was written for.
     *
     * @param string $name Document name from {@see documentNames()}.
     * @param string $svg Document bytes.
     *
     * @throws InvalidArgumentException if the name is unknown.
     * @throws UnexpectedValueException if the outcome differs from the expected one.
     */
    public static function verify(string $name, string $svg): void
    {
        $expected = self::OUTCOMES[$name]
            ?? throw new InvalidArgumentException(
                sprintf('Unknown document "%s".', $name),
            );

        $sanitizer = new Sanitizer();

        $output = $sanitizer->sanitize($svg);

        $matches = match ($expected) {
            self::KEPT => $output !== false,
            self::KEPT_ALL => $output !== false && substr_count($output, '="') === substr_count($svg, '="'),
            self::MOSTLY_DISCARDED => $output !== false && strlen($output) * 4 <= strlen($svg),
            default => $output === false && $sanitizer->sanitize(self::control($name)) !== false,
        };

        if (!$matches) {
            throw new UnexpectedValueException(
                sprintf('Document "%s" must have the outcome "%s".', $name, $expected),
            );
        }
    }

    /**
     * Builds a document dominated by the attribute grammars: point lists, transform lists, colors, lengths and numbers.
     *
     * 96 polygons and 96 rectangles carry 2,500 attributes in about 60 KiB.
     */
    private static function attributeHeavy(): string
    {
        $shapes = '';

        for ($shape = 0; $shape < 96; ++$shape) {
            $points = self::points($shape, 6);
            $x = self::coordinate($shape, 1);
            $y = self::coordinate($shape, 2);

            $angle = ($shape * 7) % 360;

            $fill = sprintf('#%06x', ($shape * 1_193_046) % 0x1000000);

            $stroke = ['CurrentColor', 'Navy', 'teal', '#F0A', '#0F0A'][$shape % 5];

            $shapes .= <<<SVG
            <polygon points="{$points}" transform="translate({$x} {$y}) rotate({$angle} 4 4) scale(0.75 1.25) skewX(-12)" fill="{$fill}" fill-opacity="0.85" fill-rule="evenodd" clip-rule="nonzero" stroke="{$stroke}" stroke-width="0.75px" stroke-opacity=".9" stroke-dasharray="2 1.5 0.5" stroke-dashoffset="-1.25" stroke-linecap="square" stroke-linejoin="bevel" stroke-miterlimit="4" vector-effect="non-scaling-stroke" pathLength="100"/><rect x="{$x}%" y="{$y}" width="12.5em" height="8rem" rx="1.5" ry="0.75" transform="matrix(1 0 0 1 {$x} {$y})" fill="{$stroke}" stroke="{$fill}" opacity="0.5"/>
            SVG;
        }

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="-12.5 -12.5 1024 768.25" preserveAspectRatio="xMidYMid meet" width="100%" height="768px" role="img" aria-hidden="false" focusable="false" aria-label="Attribute sampler">{$shapes}</svg>
        SVG;
    }

    /**
     * Builds a root with circles: 4,096 elements in all are within the element limit, one more is rejected by the
     * input limits after a scan of nearly the whole document of about 200 KiB.
     *
     * @param int $count Number of circles.
     */
    private static function circles(int $count): string
    {
        $circles = '';

        for ($circle = 0; $circle < $count; ++$circle) {
            $x = self::coordinate($circle, 1);
            $y = self::coordinate($circle, 2);

            $fill = sprintf('#%06X', ($circle * 2_654_435) % 0x1000000);

            $circles .= <<<SVG
            <circle cx="{$x}" cy="{$y}" r="1.5" fill="{$fill}"/>
            SVG;
        }

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">{$circles}</svg>
        SVG;
    }

    /**
     * Returns the accepted document that a rejected document differs from by the construct that must reject it.
     */
    private static function control(string $name): string
    {
        return match ($name) {
            'rejected-dtd' => self::dtdDocument(false),
            'rejected-element-limit' => self::circles(4_095),
            default => self::mediumIcon(),
        };
    }

    /**
     * Returns a coordinate from 0 to 63.9 with one decimal, derived from a seed and an index.
     */
    private static function coordinate(int $seed, int $index): string
    {
        $tenths = ($seed * 37 + $index * 11) % 640;

        return sprintf('%d.%d', intdiv($tenths, 10), $tenths % 10);
    }

    /**
     * Builds an editor export whose bytes are mostly metadata, styling, scripting and references the policy discards.
     */
    private static function discardedMarkup(): string
    {
        $layers = '';

        for ($layer = 0; $layer < 24; ++$layer) {
            $d = self::pathData($layer, 2);

            $layers .= <<<SVG
                <g id="layer{$layer}" inkscape:groupmode="layer" inkscape:label="Layer {$layer}" style="display:inline" class="layer" data-layer="{$layer}" onclick="select({$layer})">
                    <metadata><rdf:RDF><cc:Work rdf:about=""><dc:title>Layer {$layer}</dc:title></cc:Work></rdf:RDF></metadata>
                    <defs><linearGradient id="gradient{$layer}"><stop offset="0" style="stop-color:#ffffff"/><stop offset="1" style="stop-color:#000000"/></linearGradient></defs>
                    <text x="4" y="12" font-family="sans-serif">Label {$layer}</text>
                    <image href="data:image/png;base64,iVBORw0KGgo=" width="8" height="8"/>
                    <use href="#shape{$layer}" x="2" y="2"/>
                    <path id="shape{$layer}" class="shape" style="fill:url(#gradient{$layer})" inkscape:connector-curvature="0" sodipodi:nodetypes="cc" data-name="Shape {$layer}" d="{$d}"/>
                </g>

            SVG;
        }

        return <<<SVG
        <?xml version="1.0" encoding="UTF-8" standalone="no"?>
        <!-- Created with an SVG editor. -->
        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:inkscape="http://www.inkscape.org/namespaces/inkscape" xmlns:sodipodi="http://sodipodi.sourceforge.net/DTD/sodipodi-0.dtd" xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:cc="http://creativecommons.org/ns#" xmlns:dc="http://purl.org/dc/elements/1.1/" viewBox="0 0 64 64" sodipodi:docname="export.svg" inkscape:version="1.3">
            <sodipodi:namedview id="namedview" pagecolor="#ffffff" bordercolor="#666666" inkscape:zoom="8" inkscape:cx="32" inkscape:cy="32"/>
            <style>.shape { fill: red; } .layer { opacity: 0.5; }</style>
            <script>document.title = 'export';</script>
            <foreignObject width="64" height="64"><div xmlns="http://www.w3.org/1999/xhtml">Fallback</div></foreignObject>
        {$layers}</svg>
        SVG;
    }

    /**
     * Builds an icon with or without a DTD of nested entities, which the input limits reject at its first declaration.
     *
     * @param bool $withDtd Whether the DTD precedes the root and the title uses its entity.
     */
    private static function dtdDocument(bool $withDtd): string
    {
        $expansion = str_repeat('&lol;', 10);

        $dtd = $withDtd ? <<<DTD
        <!DOCTYPE svg [
            <!ENTITY lol "lol">
            <!ENTITY lol1 "{$expansion}">
        ]>

        DTD : '';

        $title = $withDtd ? '&lol1;' : 'lol';

        return <<<SVG
        <?xml version="1.0" encoding="UTF-8"?>
        {$dtd}<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><title>{$title}</title><path d="M3 12h18"/></svg>
        SVG;
    }

    /**
     * Reads one of the two real-world fixtures, copied from the test suite so that the corpus does not change with it.
     *
     * @throws RuntimeException if the fixture cannot be read.
     */
    private static function fixture(string $name): string
    {
        $file = __DIR__ . "/fixture/{$name}.svg";

        $contents = is_file($file) ? file_get_contents($file) : false;

        if ($contents === false) {
            throw new RuntimeException(
                sprintf('Fixture "%s" cannot be read.', $file),
            );
        }

        return $contents;
    }

    /**
     * Builds a document of about 200 KiB that stays within every input and output limit.
     *
     * 68 groups of 41 elements give 204,986 bytes, 2,789 elements, 2,858 markup tokens and a depth of 3. Every
     * element and attribute is kept, so the output has the same length.
     */
    private static function largeDocument(): string
    {
        $groups = '';

        for ($group = 0; $group < 68; ++$group) {
            $shapes = '';

            for ($shape = 0; $shape < 8; ++$shape) {
                $seed = $group * 8 + $shape;

                $d = self::pathData($seed, 2);
                $points = self::points($seed, 3);
                $x = self::coordinate($seed, 1);
                $y = self::coordinate($seed, 2);

                $color = sprintf('#%06X', ($seed * 2_654_435) % 0x1000000);

                $shapes .= <<<SVG
                <path d="{$d}" fill="{$color}" fill-rule="evenodd" stroke-width="0.5"/><rect x="{$x}" y="{$y}" width="6.5" height="4" rx="1"/><circle cx="{$x}" cy="{$y}" r="2.25" fill-opacity="0.8"/><polyline points="{$points}" fill="none" stroke-linecap="round"/><line x1="{$x}" y1="0" x2="{$y}" y2="64" stroke-dasharray="2 1"/>
                SVG;
            }

            $translate = sprintf('translate(%d %d)', ($group % 9) * 64, intdiv($group, 9) * 64);

            $groups .= <<<SVG
            <g transform="{$translate}" stroke="navy" stroke-linejoin="round">{$shapes}</g>
            SVG;
        }

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512" width="576" height="512">{$groups}</svg>
        SVG;
    }

    /**
     * Builds an icon that is a single path with 25 KiB of path data in 1,200 segments, dominated by the path grammar.
     */
    private static function longPathData(): string
    {
        $d = self::pathData(7, 1_200);

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><path d="{$d}"/></svg>
        SVG;
    }

    /**
     * Builds an icon of several kilobytes with long path data, transforms and presentation attributes.
     */
    private static function mediumIcon(): string
    {
        $paths = '';

        for ($path = 0; $path < 16; ++$path) {
            $d = self::pathData($path, 12);

            $x = ($path % 4) * 64;

            $y = intdiv($path, 4) * 64;

            $angle = ($path * 15) % 90;

            $color = sprintf('#%06X', ($path * 1_193_046) % 0x1000000);

            $paths .= <<<SVG
                    <path d="{$d}" transform="translate({$x} {$y}) rotate({$angle} 32 32)" fill="{$color}" stroke="navy" stroke-width="1.5" stroke-linejoin="round" fill-rule="evenodd" opacity="0.9"/>

            SVG;
        }

        $points = self::points(11, 12);

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" role="img" aria-label="Pattern sampler">
            <title>Pattern sampler</title>
            <desc>Sixteen tiles with curves, arcs and transforms.</desc>
            <g stroke-linecap="round" fill-opacity="0.75">
        {$paths}        <polygon points="{$points}" fill="none" stroke="teal"/>
                <circle cx="128" cy="128" r="12" fill="currentColor"/>
                <rect x="4" y="4" width="248" height="248" rx="8" fill="none" stroke="gray" stroke-dasharray="4 2"/>
            </g>
        </svg>
        SVG;
    }

    /**
     * Builds the medium icon followed by misnested tags, which pass the input limits and fail XML parsing at the end.
     */
    private static function misnested(): string
    {
        $icon = self::mediumIcon();

        return substr($icon, 0, -strlen('</svg>')) . '<g><title>Misnested</g></title></svg>';
    }

    /**
     * Builds closed path data that mixes absolute and relative curves, lines and arcs.
     *
     * @param int $seed Seed of the coordinates.
     * @param int $segments Number of segments after the initial move.
     */
    private static function pathData(int $seed, int $segments): string
    {
        $data = 'M' . self::coordinate($seed, 0) . ' ' . self::coordinate($seed, 1);

        for ($segment = 1; $segment <= $segments; ++$segment) {
            $base = $segment * 7;

            $data .= match ($segment % 5) {
                0 => sprintf(
                    'C%s %s %s %s %s %s',
                    self::coordinate($seed, $base),
                    self::coordinate($seed, $base + 1),
                    self::coordinate($seed, $base + 2),
                    self::coordinate($seed, $base + 3),
                    self::coordinate($seed, $base + 4),
                    self::coordinate($seed, $base + 5),
                ),
                1 => sprintf(
                    's%s %s %s %s',
                    self::relative($seed, $base),
                    self::relative($seed, $base + 1),
                    self::relative($seed, $base + 2),
                    self::relative($seed, $base + 3),
                ),
                2 => sprintf(
                    'L%s %s',
                    self::coordinate($seed, $base),
                    self::coordinate($seed, $base + 1),
                ),
                3 => sprintf(
                    'q%s %s %s %s',
                    self::relative($seed, $base),
                    self::relative($seed, $base + 1),
                    self::relative($seed, $base + 2),
                    self::relative($seed, $base + 3),
                ),
                default => sprintf(
                    'a%s %s 0 %d %d %s %s',
                    self::coordinate($seed, $base),
                    self::coordinate($seed, $base + 1),
                    $segment % 2,
                    ($segment + $seed) % 2,
                    self::relative($seed, $base + 2),
                    self::relative($seed, $base + 3),
                ),
            };
        }

        return $data . 'Z';
    }

    /**
     * Builds a point list of comma-separated coordinate pairs.
     *
     * @param int $seed Seed of the coordinates.
     * @param int $count Number of points.
     */
    private static function points(int $seed, int $count): string
    {
        $points = '';

        for ($point = 0; $point < $count; ++$point) {
            $points .= ($point === 0 ? '' : ' ')
                . self::coordinate($seed, $point * 2) . ',' . self::coordinate($seed, $point * 2 + 1);
        }

        return $points;
    }

    /**
     * Returns a signed relative offset from -32 to 31.9 with one decimal.
     */
    private static function relative(int $seed, int $index): string
    {
        $tenths = ($seed * 37 + $index * 11) % 640 - 320;
        $sign = $tenths < 0 ? '-' : '';
        $magnitude = $tenths < 0 ? -$tenths : $tenths;

        return sprintf(
            '%s%d.%d',
            $sign,
            intdiv($magnitude, 10),
            $magnitude % 10,
        );
    }

    /**
     * Builds a typical small icon with one path.
     */
    private static function smallIcon(): string
    {
        return <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
        SVG;
    }
}
