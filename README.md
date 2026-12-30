<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <img src="https://raw.githubusercontent.com/ui-awesome/.github/refs/heads/main/logo/ui_awesome.png" alt="UI Awesome" width="25%">
    </picture>
    <h1 align="center">SVG Sanitizer</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/ui-awesome/svg-sanitizer/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/ui-awesome/svg-sanitizer" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/ui-awesome/svg-sanitizer.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/ui-awesome/svg-sanitizer/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fui-awesome%2Fsvg-sanitizer%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/ui-awesome/svg-sanitizer/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Static SVG icon sanitizer for PHP</strong><br>
    <em>Rebuild an untrusted icon as bounded, namespace-aware markup for an inline SVG element.</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/ui-awesome/svg-sanitizer/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/ui-awesome/svg-sanitizer/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Quick start

### Installation

```bash
composer require ui-awesome/svg-sanitizer:^0.3
```

The package requires PHP `8.4` or later with the `dom` and `libxml` extensions and has no other runtime dependencies.

### Usage

An application stores icons that its users upload and renders them inline. This one comes from a design tool: it carries
an editor class, a load handler, a script and a remote image next to the artwork.

```php
use uiawesome\svg\sanitizer\Sanitizer;

$upload = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="icon-export" onload="track()">
    <title>Harbor map</title>
    <script>track()</script>
    <path fill="currentColor" d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/>
    <image href="https://example.com/pixel.png"/>
</svg>
SVG;

// One instance serves every upload: the sanitizer keeps no state between calls.
$sanitizer = new Sanitizer();

$icon = $sanitizer->sanitize($upload);

// false means the document was rejected as a whole; there is no partial result to fall back on.
if ($icon === false) {
    throw new UnexpectedValueException(
        'The uploaded icon was rejected.',
    );
}

// Store and render $icon, never $upload: the title, viewport, fill and geometry are rebuilt,
// while the class, the handler, the script and the image are gone.
echo $icon;
// <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><title>Harbor map</title><path fill="currentColor" d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/></svg>
```

The same call covers the other outcomes:

```php
// An unsupported value removes its attribute and keeps the element: the paint reference is dropped.
$sanitizer->sanitize('<svg xmlns="http://www.w3.org/2000/svg"><rect width="8" height="8" fill="url(#paint)"/></svg>');
// <svg xmlns="http://www.w3.org/2000/svg"><rect width="8" height="8"/></svg>

// A document type declaration rejects the document before it reaches the XML parser.
$sanitizer->sanitize('<!DOCTYPE svg><svg xmlns="http://www.w3.org/2000/svg"/>'); // false

// The root must belong to the SVG namespace.
$sanitizer->sanitize('<svg viewBox="0 0 24 24"/>'); // false

// Sanitized markup is stable: a second pass returns the same bytes.
$sanitizer->sanitize($icon) === $icon; // true
```

A successful call returns one SVG root without an XML declaration. It can be passed to `DOMDocument::loadXML()` or
inserted as markup where an inline SVG element belongs. The caller supplies the bytes and handles file reads and
failures.

## What survives

| Content       | Accepted forms                                                                                                                                                             |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Structure     | One `svg` root in the SVG namespace, including a root written with a namespace prefix. Groups may contain groups and shapes.                                               |
| Shapes        | `path`, `rect`, `circle`, `ellipse`, `line`, `polyline`, and `polygon`, with geometry validated for each element.                                                          |
| Labels        | Direct Unicode text in `title` and `desc`, also when the label has no namespace. Nested elements and their text are discarded.                                             |
| Presentation  | `viewBox`, dimensions, numeric transforms, opacity, fill and stroke rules, and selected stroke details. Paint accepts listed color names, hex, `none`, and `currentColor`. |
| Class rules   | Paint, fill, stroke and opacity declarations of simple class rules in the root's stylesheets, written as presentation attributes. See [Class rules](#class-rules).         |
| Accessibility | On the root, selected values for `role`, `aria-hidden`, `aria-label`, and `focusable`.                                                                                     |

Paint keywords are `none`, `currentColor`, `transparent`, `black`, `silver`, `gray`, `white`, `maroon`, `red`, `purple`,
`fuchsia`, `green`, `lime`, `olive`, `yellow`, `navy`, `blue`, `teal`, `aqua`, and `orange`. Keyword matching is
case-insensitive. Hex colors accept three, four, six or eight digits. Accessibility labels on the root accept Unicode
letters, marks, numbers, punctuation and spaces within 256 bytes.

Unrecognized elements lose their entire subtree. An unsupported attribute or value is removed while its element can
survive. The output never contains stylesheets, inline CSS, event attributes, identifiers, classes, links, images,
reusable symbols, gradients, filters, animation, or foreign markup. This can change an illustration's appearance or
leave an empty icon. An empty valid SVG root is a successful result. Icons sized only by stylesheet classes need
explicit width and height or application styling after sanitization. Direct label text keeps its spacing after XML
line-ending normalization. Formatting between shapes is discarded.

A `title` or `desc` element without a namespace, as some icon sets export `<title xmlns="">`, is kept as an SVG label
where an SVG label would be: inside the root, a group or a shape, with its direct text only. Every other element without
a namespace, and every label in another namespace, is discarded.

## Class rules

Design tools such as Adobe Illustrator paint shapes through a `<style>` element and `class` attributes. The sanitizer
writes the declarations of simple class rules as presentation attributes on the elements that carry the class, then
drops the stylesheet and the classes. Every written value passes the same grammar as the attribute itself.

```xml
<style type="text/css">.st0{fill:#40B3D8;} .st1{fill-rule:evenodd;clip-rule:evenodd;fill:#F18A2A;}</style>
<path class="st1" d="M0 0h8v8H0z"/>
<!-- becomes -->
<path d="M0 0h8v8H0z" fill-rule="evenodd" clip-rule="evenodd" fill="#F18A2A"/>
```

| Part         | Accepted                                                                                                                                                                                                                        |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Stylesheets  | `style` elements in the SVG namespace that are children of the root, without a `media` attribute and with no `type` or `type="text/css"`. Their direct text and CDATA sections count, up to 64 KiB in all.                      |
| Selectors    | One class (`.st0`) or a comma-separated list of classes (`.st0, .st1`), with ASCII names that are compared case-sensitively. Up to 1,024 class selectors in all.                                                                |
| Declarations | `fill`, `stroke`, `fill-rule`, `clip-rule`, `opacity`, `fill-opacity`, `stroke-opacity`, `stroke-width`, `stroke-linecap`, `stroke-linejoin`, `stroke-miterlimit`, `stroke-dasharray`, `stroke-dashoffset` and `vector-effect`. |
| Elements     | The root, groups and shapes, with up to eight class names each. Unknown class names are ignored.                                                                                                                                |

Precedence follows CSS. A class rule overrides the presentation attribute of the same name on its element, the later of
two rules wins whatever the order of the class names, and a later declaration in a rule overrides an earlier one. A
declaration whose value the grammar rejects is ignored, so an earlier accepted declaration of the same property still
applies. Declarations end at semicolons outside parentheses and square brackets, so text inside a parenthesized value
never becomes a declaration. Property names are case-insensitive. Inline `style` attributes are not read, although a
browser lets them override class rules.

Everything else contributes nothing: other selectors, such as element, identifier, compound, descendant and pseudo-class
selectors, at-rules and their blocks, nested rules, `url()` and color functions, `!important`, other properties and
`style` elements elsewhere in the document. Comments are skipped and quoted strings are read as empty. A stylesheet that
contains a backslash, which can start a CSS escape, contributes no rule, and an unterminated block ends the rules of its
stylesheet. When the stylesheets exceed 64 KiB or 1,024 class selectors, or an element carries more than eight class
names, no class rule applies to the document or to that element, as if the stylesheets or the class names were absent.
Markup that class rules grow beyond 256 KiB rejects the document, like any other output over the limit.

## Document limits

The input must be UTF-8 XML `1.0` with a single namespaced SVG root. A UTF-8 BOM and matching XML declaration are
accepted. A DTD, a parser diagnostic, malformed XML, a different encoding, or a document limit violation returns
`false`. Comments and processing instructions are discarded.

| Limit                                                                                       | Maximum |
| ------------------------------------------------------------------------------------------- | ------: |
| Input and serialized output, each                                                           | 256 KiB |
| Elements, including discarded subtrees                                                      |   4,096 |
| Element depth, including the root                                                           |      32 |
| Attributes per element, including namespace declarations                                    |      64 |
| Raw bytes per namespace declaration value                                                   |     256 |
| Markup tokens, including closing tags, comments, CDATA sections and processing instructions |  16,384 |

Geometry and presentation rules also bound individual values. A numeric token can contain up to 32 bytes and have an
absolute value of up to 1,000,000. A path can contain up to 4,096 argument groups and a transform up to eight
operations.

Start tags are checked with PCRE before parsing. A tag with 64 attributes needs a `pcre.backtrack_limit` of at most 400,
and a document with a tag that exceeds the configured limit returns `false`. PHP's default limit is 1,000,000.

## Benchmark

[![Tally](https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/benchmark.yml?style=for-the-badge&label=Tally&logo=github)](https://github.com/ui-awesome/svg-sanitizer/actions/workflows/benchmark.yml)
[![PHPBench](https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/benchmark.yml?style=for-the-badge&label=PHPBench&logo=github)](https://github.com/ui-awesome/svg-sanitizer/actions/workflows/benchmark.yml)

Version `0.3.0` against `0.2.0`, on the same inputs. Both ran on one Ryzen 5 5600X with PHP `8.6.0`, OPcache enabled and
JIT disabled. Time is the PHPBench mode of ten iterations; instructions are counted by Tally under Valgrind and do not
depend on the load of the machine.

| Workload                                    | `0.2.0` (µs) | `0.3.0` (µs) |  Time | Instructions |
| ------------------------------------------- | -----------: | -----------: | ----: | -----------: |
| SVG document of 200 KiB, 2,789 elements     |       17,919 |       17,731 | -1.0% |        +0.0% |
| SVG document of 58 KiB, mostly attributes   |        3,909 |        3,999 | +2.3% |        +0.0% |
| Icon with 25 KiB of path data               |        1,627 |        1,648 | +1.3% |        +0.0% |
| Editor export of 20 KiB, mostly discarded   |          690 |          695 | +0.9% |        +0.0% |
| Icon of 7 KiB                               |          519 |          524 | +0.9% |        +0.0% |
| Icon of 260 bytes                           |           26 |           26 | -0.0% |        +0.0% |
| Document of 207 KiB, over the element limit |        1,243 |        1,233 | -0.8% |        +0.0% |
| Document rejected for its DTD               |            1 |            1 | +2.9% |        +0.0% |

Each row is one `Sanitizer::sanitize()` call with the same output in both versions. `0.3.0` renames the namespace and
changes nothing else in the code, so the instruction counts stay the same and the time differences are noise. See the
[methodology and results](https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/benchmark.md) for all 11 cases and
what the numbers do not show.

## Documentation

Practical guides for sanitizing static SVG icons and for the package's development checks.

- 📚 [Installation guide](https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/installation.md)
- 💡 [Usage examples](https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/examples.md)
- 🧪 [Testing guide](https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/testing.md)
- 📊 [Benchmark](https://github.com/ui-awesome/svg-sanitizer/blob/main/docs/benchmark.md)
- 🔄 [Upgrade guide](UPGRADE.md)

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Latest Stable Version](https://img.shields.io/packagist/v/ui-awesome/svg-sanitizer.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/ui-awesome/svg-sanitizer)
[![Total Downloads](https://img.shields.io/packagist/dt/ui-awesome/svg-sanitizer.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/ui-awesome/svg-sanitizer)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/ui-awesome/svg-sanitizer/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/ui-awesome/svg-sanitizer/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1488311141%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1488311141?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/ui-awesome/svg-sanitizer/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/ui-awesome/svg-sanitizer)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/ui-awesome/svg-sanitizer/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/ui-awesome/svg-sanitizer/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
