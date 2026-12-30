<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer\tests\provider;

use uiawesome\svg\sanitizer\tests\AttributeTest;

/**
 * Data provider for {@see AttributeTest} test cases.
 */
final class AttributeProvider
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function supportedValues(): array
    {
        return [
            'accented accessible label' => [
                'svg',
                'aria-label',
                'Ícono 2',
            ],
            'alignment with repeated spaces' => [
                'svg',
                'preserveAspectRatio',
                'xMaxYMid   slice',
            ],
            'arc flags written together' => [
                'path',
                'd',
                'M0 0A0 4 -15 011.75-.5',
            ],
            'arc repeated without a command' => [
                'path',
                'd',
                'M0 0A1 1 0 0 1 2 2 1 1 0 1 0 3 3',
            ],
            'clip rule' => [
                'path',
                'clip-rule',
                'nonzero',
            ],
            'comma after a coordinate pair' => [
                'polygon',
                'points',
                '1, 2 3, 4',
            ],
            'comma between implicit path groups' => [
                'path',
                'd',
                'M0 0,1 1',
            ],
            'comma between transform functions' => [
                'g',
                'transform',
                'translate(1),scale(2)',
            ],
            'comma-separated points' => [
                'polygon',
                'points',
                '2,3 4,5',
            ],
            'compact path' => [
                'path',
                'd',
                'M.5-.25L1e1 2a2 2 0 011 2z',
            ],
            'compact points' => [
                'polyline',
                'points',
                '4-2',
            ],
            'compact transform arguments' => [
                'g',
                'transform',
                'translate(2-3) scale(.5.5)',
            ],
            'coordinate at the magnitude limit after another coordinate' => [
                'polygon',
                'points',
                '0 1000000 1 1',
            ],
            'coordinate at the magnitude limit with a leading zero' => [
                'line',
                'x2',
                '01000000',
            ],
            'coordinate at the magnitude limit' => [
                'line',
                'x2',
                '1000000',
            ],
            'coordinate at the negative magnitude limit' => [
                'line',
                'x1',
                '-1000000',
            ],
            'coordinate just below the magnitude limit' => [
                'line',
                'x2',
                '999999.9999999999999',
            ],
            'coordinate of six integer digits' => [
                'line',
                'x2',
                '-999999.75',
            ],
            'cubic and smooth curves' => [
                'path',
                'd',
                'M0 0C1 1 2 2 3 3S4 4 5 5',
            ],
            'dash offset' => [
                'g',
                'stroke-dashoffset',
                '-3',
            ],
            'dash pattern' => [
                'g',
                'stroke-dasharray',
                '4 2,1',
            ],
            'eight-digit hex fill' => [
                'g',
                'fill',
                '#aAbBcCdD',
            ],
            'ellipse center' => [
                'ellipse',
                'cx',
                '-5',
            ],
            'em height' => [
                'svg',
                'height',
                '1.5em',
            ],
            'exponent at the magnitude limit' => [
                'line',
                'x1',
                '1.0000000000000000000e6',
            ],
            'fill opacity' => [
                'g',
                'fill-opacity',
                '0.25',
            ],
            'fill rule' => [
                'g',
                'fill-rule',
                'evenodd',
            ],
            'four-digit hex stroke' => [
                'g',
                'stroke',
                '#0a1F',
            ],
            'fraction without integer digits before a unit' => [
                'rect',
                'x',
                '.5px',
            ],
            'fractional opacity' => [
                'g',
                'opacity',
                '0.5',
            ],
            'hidden root' => [
                'svg',
                'aria-hidden',
                'true',
            ],
            'horizontal, vertical and closepath commands' => [
                'path',
                'd',
                'M0 0H1V1Z',
            ],
            'image role' => [
                'svg',
                'role',
                'img',
            ],
            'implicit horizontal and vertical repetitions' => [
                'path',
                'd',
                'M0 0H1 2V3 4',
            ],
            'label with punctuation' => [
                'svg',
                'aria-label',
                'R&D — «São Paulo»',
            ],
            'line cap keyword' => [
                'line',
                'stroke-linecap',
                'round',
            ],
            'line join keyword' => [
                'polyline',
                'stroke-linejoin',
                'bevel',
            ],
            'lowercase moveto' => [
                'path',
                'd',
                'm1-1h2',
            ],
            'matrix' => [
                'g',
                'transform',
                'matrix(1 0 0 1 0 0)',
            ],
            'miter limit at the minimum' => [
                'g',
                'stroke-miterlimit',
                '1',
            ],
            'miter limit just above the minimum' => [
                'g',
                'stroke-miterlimit',
                '1.0000000000000000001',
            ],
            'mixed-case paint keyword' => [
                'g',
                'fill',
                'CurrentColor',
            ],
            'moveto after closepath' => [
                'path',
                'd',
                'M0 0zM1 1',
            ],
            'negative zero radius' => [
                'circle',
                'r',
                '-0',
            ],
            'negative zero width' => [
                'rect',
                'width',
                '-0e-999',
            ],
            'no alignment with meet' => [
                'svg',
                'preserveAspectRatio',
                'none meet',
            ],
            'no dash pattern' => [
                'g',
                'stroke-dasharray',
                'none',
            ],
            'non-focusable root' => [
                'svg',
                'focusable',
                'false',
            ],
            'non-scaling stroke' => [
                'g',
                'vector-effect',
                'non-scaling-stroke',
            ],
            'number with a trailing point' => [
                'path',
                'd',
                'M0 0 L1. 3',
            ],
            'numeric token of 32 bytes' => [
                'rect',
                'x',
                '00000000000000000000000000000001',
            ],
            'opacity at the maximum' => [
                'g',
                'opacity',
                '1',
            ],
            'opacity at the minimum' => [
                'g',
                'opacity',
                '0',
            ],
            'opacity just below the maximum' => [
                'g',
                'opacity',
                '0.9999999999999999999',
            ],
            'opacity with an exponent' => [
                'g',
                'opacity',
                '5e-1',
            ],
            'percentage height' => [
                'rect',
                'height',
                '50%',
            ],
            'pixel width' => [
                'rect',
                'width',
                '12px',
            ],
            'positive opacity that underflows to zero' => [
                'g',
                'opacity',
                '1e-999',
            ],
            'positive width that underflows to zero' => [
                'rect',
                'width',
                '1e-999',
            ],
            'rect corner radius' => [
                'rect',
                'ry',
                '2',
            ],
            'relative quadratic path' => [
                'path',
                'd',
                'M1e-2.5q2 4 0 0t3 1z',
            ],
            'rem stroke width' => [
                'g',
                'stroke-width',
                '0.5rem',
            ],
            'root version' => [
                'svg',
                'version',
                '1.1',
            ],
            'rotation about a point' => [
                'g',
                'transform',
                'rotate(45 1 2)',
            ],
            'scale at the magnitude limit through an exponent' => [
                'g',
                'transform',
                'scale(100000000000000000000.e-14)',
            ],
            'scale with a trailing point' => [
                'g',
                'transform',
                'scale(1.)',
            ],
            'signed zero viewBox with commas' => [
                'svg',
                'viewBox',
                '-0,0,16,-0e5',
            ],
            'skew along x' => [
                'g',
                'transform',
                'skewX(10)',
            ],
            'skew along y' => [
                'g',
                'transform',
                'skewY(-5)',
            ],
            'space before a transform argument list' => [
                'g',
                'transform',
                'scale (2)',
            ],
            'spaces inside a transform argument list' => [
                'g',
                'transform',
                'translate( 1 2 )',
            ],
            'stroke opacity' => [
                'g',
                'stroke-opacity',
                '1',
            ],
            'transform list' => [
                'g',
                'transform',
                'translate(1 2) rotate(-45)',
            ],
            'uppercase exponent with a plus sign' => [
                'line',
                'y1',
                '2.5E+2',
            ],
            'whitespace after command letters' => [
                'path',
                'd',
                'M 0 0 L 1 1',
            ],
            'width with a trailing point' => [
                'rect',
                'width',
                '1.',
            ],
            'zero dash array' => [
                'g',
                'stroke-dasharray',
                '0,0',
            ],
            'zero path length' => [
                'path',
                'pathLength',
                '0',
            ],
            'zero radius' => [
                'circle',
                'r',
                '0',
            ],
            'zero with an exponent' => [
                'line',
                'x1',
                '0e3',
            ],
            'zero-width viewBox' => [
                'svg',
                'viewBox',
                '0 0 0 16',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function unsupportedValues(): array
    {
        return [
            'angle unit in a transform' => [
                'g',
                'transform',
                'rotate(1px)',
            ],
            'arc flag other than zero or one' => [
                'path',
                'd',
                'M0 0A2 2 0 2 0 1 1',
            ],
            'arc radius above the magnitude limit' => [
                'path',
                'd',
                'M0 0A1000000.0000000000001 1',
            ],
            'arc radius of 33 bytes before its flags' => [
                'path',
                'd',
                'M0 0A' . str_repeat('0', 32) . '1 5',
            ],
            'arc radius that underflows below zero with every argument' => [
                'path',
                'd',
                'M0 0A-1e-999 1 0 0 0 1 1',
            ],
            'arc radius that underflows below zero' => [
                'path',
                'd',
                'M0 0A-1e-999 1 0 0 0',
            ],
            'attribute of another element' => [
                'path',
                'viewBox',
                '0 0 4 4',
            ],
            'circle radius on an ellipse' => [
                'ellipse',
                'r',
                '1',
            ],
            'closepath followed by a number' => [
                'path',
                'd',
                'M0 0z1 1',
            ],
            'comma before a path command' => [
                'path',
                'd',
                'M0 0,L1 1',
            ],
            'comma before the first path argument' => [
                'path',
                'd',
                'M,0 0',
            ],
            'coordinate above the magnitude limit' => [
                'line',
                'x2',
                '1000001',
            ],
            'coordinate below the negative magnitude limit' => [
                'line',
                'x1',
                '-1000001',
            ],
            'coordinate just above the magnitude limit' => [
                'line',
                'x2',
                '1000000.0000000000001',
            ],
            'coordinate just below the negative magnitude limit' => [
                'line',
                'x1',
                '-1.0000000000000000001e6',
            ],
            'coordinate of seven integer digits with a fraction' => [
                'line',
                'x2',
                '1000000.5',
            ],
            'custom property paint' => [
                'g',
                'fill',
                'var(--sample)',
            ],
            'dash array with a trailing comma' => [
                'g',
                'stroke-dasharray',
                '1,',
            ],
            'dash lengths without a separator' => [
                'g',
                'stroke-dasharray',
                '1.5.5',
            ],
            'dash that underflows below zero' => [
                'g',
                'stroke-dasharray',
                '0,-1e-999',
            ],
            'double comma in a transform' => [
                'g',
                'transform',
                'translate(1,,2)',
            ],
            'double comma in points' => [
                'polygon',
                'points',
                '1,2,,3,4',
            ],
            'ellipse radius on a circle' => [
                'circle',
                'rx',
                '1',
            ],
            'empty paint' => [
                'g',
                'fill',
                '',
            ],
            'empty transform argument list' => [
                'g',
                'transform',
                'translate()',
            ],
            'exponent with two signs' => [
                'line',
                'x1',
                '1e--5',
            ],
            'five-digit hex fill' => [
                'g',
                'fill',
                '#abcd0',
            ],
            'focusable group' => [
                'g',
                'focusable',
                'false',
            ],
            'group path length' => [
                'g',
                'pathLength',
                '1',
            ],
            'group role' => [
                'g',
                'role',
                'img',
            ],
            'group version' => [
                'g',
                'version',
                '1.1',
            ],
            'hidden shape' => [
                'circle',
                'aria-hidden',
                'true',
            ],
            'implicit lineto without a first coordinate' => [
                'path',
                'd',
                'L0 1',
            ],
            'incomplete coordinate pair' => [
                'path',
                'd',
                'M0',
            ],
            'inherited stroke' => [
                'g',
                'stroke',
                'inherit',
            ],
            'invalid alignment keyword' => [
                'svg',
                'preserveAspectRatio',
                'none     invalid',
            ],
            'label with angle brackets' => [
                'svg',
                'aria-label',
                'section <example>',
            ],
            'matrix with five arguments' => [
                'g',
                'transform',
                'matrix(1 0 0 1 0)',
            ],
            'matrix with seven arguments' => [
                'g',
                'transform',
                'matrix(1 0 0 1 0 0 0)',
            ],
            'miter limit below the minimum' => [
                'g',
                'stroke-miterlimit',
                '0.5',
            ],
            'miter limit just below the minimum' => [
                'g',
                'stroke-miterlimit',
                '0.9999999999999999999',
            ],
            'negative arc radius followed by enough numbers' => [
                'path',
                'd',
                'M0 0A-1 1 0 0 0',
            ],
            'negative arc radius' => [
                'path',
                'd',
                'M0 0A-1 1 0 0 1 2 2',
            ],
            'negative circle radius' => [
                'circle',
                'r',
                '-1',
            ],
            'negative dash' => [
                'g',
                'stroke-dasharray',
                '-1,2',
            ],
            'negative ellipse radius' => [
                'ellipse',
                'rx',
                '-1',
            ],
            'negative miter limit' => [
                'g',
                'stroke-miterlimit',
                '-2',
            ],
            'negative opacity of seven integer digits with an exponent' => [
                'g',
                'opacity',
                '-1000000e-7',
            ],
            'negative opacity' => [
                'g',
                'opacity',
                '-0.01',
            ],
            'negative stroke width' => [
                'g',
                'stroke-width',
                '-1',
            ],
            'negative viewBox width' => [
                'svg',
                'viewBox',
                '0 0 -1 16',
            ],
            'negative width' => [
                'rect',
                'width',
                '-2',
            ],
            'numeric token of 33 bytes' => [
                'rect',
                'x',
                '000000000000000000000000000000001',
            ],
            'odd number of points' => [
                'polyline',
                'points',
                '1,2 3',
            ],
            'one-digit exponent above the magnitude limit' => [
                'line',
                'x1',
                '1e7',
            ],
            'opacity above the maximum' => [
                'g',
                'opacity',
                '1.01',
            ],
            'opacity just above the maximum' => [
                'g',
                'opacity',
                '1.0000000000000000001',
            ],
            'opacity that underflows below zero' => [
                'g',
                'opacity',
                '-1e-999',
            ],
            'paint reference' => [
                'g',
                'stroke',
                'url(#paint)',
            ],
            'path data on a rectangle' => [
                'rect',
                'd',
                'M0 0',
            ],
            'path length that underflows below zero' => [
                'path',
                'pathLength',
                '-1e-999',
            ],
            'point list with a trailing comma' => [
                'polyline',
                'points',
                '0,0 1,',
            ],
            'point without digits in a path' => [
                'path',
                'd',
                'M0 0 L. 3',
            ],
            'presentation attribute on a description' => [
                'desc',
                'opacity',
                '1',
            ],
            'presentation attribute on a title' => [
                'title',
                'fill',
                'red',
            ],
            'rectangle center' => [
                'rect',
                'cx',
                '1',
            ],
            'rotation with four arguments' => [
                'g',
                'transform',
                'rotate(1 2 3 4)',
            ],
            'rotation with two arguments' => [
                'g',
                'transform',
                'rotate(1 2)',
            ],
            'scale above the magnitude limit through an exponent' => [
                'g',
                'transform',
                'scale(100000000000000000001.e-14)',
            ],
            'scale with three arguments' => [
                'g',
                'transform',
                'scale(1 2 3)',
            ],
            'skew with two arguments' => [
                'g',
                'transform',
                'skewX(1 2)',
            ],
            'suffix after a miter limit' => [
                'g',
                'stroke-miterlimit',
                '2x',
            ],
            'suffix after a path length' => [
                'path',
                'pathLength',
                '1x',
            ],
            'suffix after an opacity' => [
                'g',
                'opacity',
                '0.5x',
            ],
            'text after a transform' => [
                'g',
                'transform',
                'scale(1) x',
            ],
            'trailing comma after a transform' => [
                'g',
                'transform',
                'scale(1),',
            ],
            'translation with three arguments' => [
                'g',
                'transform',
                'translate(1 2 3)',
            ],
            'unit of length outside the grammar' => [
                'rect',
                'height',
                '1inch',
            ],
            'unit without a number' => [
                'rect',
                'width',
                'px',
            ],
            'unknown transform function' => [
                'g',
                'transform',
                'skew(1)',
            ],
            'uppercase exponent above the magnitude limit' => [
                'line',
                'x2',
                '1.0000000000000000001E6',
            ],
            'uppercase transform function' => [
                'g',
                'transform',
                'Scale(1)',
            ],
            'vector effect outside the list' => [
                'g',
                'vector-effect',
                'scaling',
            ],
            'viewBox above the magnitude limit' => [
                'svg',
                'viewBox',
                '0 0 1e999 3',
            ],
            'viewBox height that underflows below zero' => [
                'svg',
                'viewBox',
                '0 0 1 -1e-999',
            ],
            'viewBox width that underflows below zero' => [
                'svg',
                'viewBox',
                '0 0 -1e-999 1',
            ],
            'viewBox with a trailing comma' => [
                'svg',
                'viewBox',
                '0 0 1 1,',
            ],
            'viewBox with five numbers' => [
                'svg',
                'viewBox',
                '0 0 1 1 1',
            ],
            'viewBox with three numbers' => [
                'svg',
                'viewBox',
                '0 0 16',
            ],
            'viewBox without separators' => [
                'svg',
                'viewBox',
                '0-1 4 4',
            ],
            'width that underflows below zero' => [
                'rect',
                'width',
                '-1e-999',
            ],
        ];
    }
}
