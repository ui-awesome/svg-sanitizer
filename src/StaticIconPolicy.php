<?php

declare(strict_types=1);

namespace uiawesome\svg\sanitizer;

use function in_array;
use function preg_match;
use function strlen;
use function strtolower;
use function trim;

/**
 * Defines the elements, text, literal attribute values and stylesheet declarations that a static icon keeps.
 *
 * Callers pass unprefixed local names after checking that elements belong to the SVG namespace, or are labels without
 * a namespace, and that attributes are unqualified.
 */
final class StaticIconPolicy
{
    /**
     * Paint keywords, compared case-insensitively.
     */
    private const array COLORS = [
        'none',
        'currentcolor',
        'transparent',
        'black',
        'silver',
        'gray',
        'white',
        'maroon',
        'red',
        'purple',
        'fuchsia',
        'green',
        'lime',
        'olive',
        'yellow',
        'navy',
        'blue',
        'teal',
        'aqua',
        'orange',
    ];
    /**
     * Elements that can contain groups and shapes.
     */
    private const array CONTAINERS = [
        'svg',
        'g',
    ];
    /**
     * Elements that can carry presentation attributes and labels.
     */
    private const array DRAWABLE = [
        ...self::CONTAINERS,
        ...self::SHAPES,
    ];
    /**
     * Elements whose direct text is kept as an accessible label.
     */
    private const array LABELS = [
        'title',
        'desc',
    ];
    /**
     * Raw byte budget of any attribute value without a narrower budget.
     */
    private const int MAX_ATTRIBUTE_BYTES = 65_536;
    /**
     * Raw byte budget of an `aria-label` value.
     */
    private const int MAX_LABEL_BYTES = 256;
    /**
     * Raw byte budget of a `transform` value.
     */
    private const int MAX_TRANSFORM_BYTES = 512;
    /**
     * Basic shapes and paths.
     */
    private const array SHAPES = [
        'path',
        'rect',
        'circle',
        'ellipse',
        'line',
        'polyline',
        'polygon',
    ];

    /**
     * Validates an unqualified attribute against the element's static value grammar.
     *
     * The raw value, surrounding whitespace included, may hold 256 bytes for `aria-label`, 512 for `transform` and
     * 64 KiB otherwise; the grammar applies to the value without that whitespace. Labels accept no attributes.
     *
     * @param string $element Local name of the element that carries the attribute.
     * @param string $name Local name of the attribute.
     * @param string $value Attribute value as parsed.
     *
     * @return bool `true` if the element accepts the attribute with this value, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG2/coords.html#PreserveAspectRatioAttribute
     */
    public static function allowsAttribute(string $element, string $name, string $value): bool
    {
        $maxBytes = match ($name) {
            'aria-label' => self::MAX_LABEL_BYTES,
            'transform' => self::MAX_TRANSFORM_BYTES,
            default => self::MAX_ATTRIBUTE_BYTES,
        };

        if (!in_array($element, self::DRAWABLE, true) || strlen($value) > $maxBytes) {
            return false;
        }

        $value = trim($value, Geometry::WHITESPACE);

        return match ($name) {
            'viewBox' => $element === 'svg' && Geometry::isViewBox($value),
            'preserveAspectRatio' => $element === 'svg' && preg_match(
                '~\A(?:none|x(?:Min|Mid|Max)Y(?:Min|Mid|Max))(?:[ \t\r\n]++(?:meet|slice))?\z~',
                $value,
            ) === 1,
            'version' => $element === 'svg' && in_array($value, ['1.0', '1.1', '2.0'], true),
            'role' => $element === 'svg' && in_array($value, ['img', 'presentation', 'none'], true),
            'aria-hidden' => $element === 'svg' && in_array($value, ['true', 'false'], true),
            'focusable' => $element === 'svg' && $value === 'false',
            // Letters, marks, numbers, punctuation and spaces: symbols such as `<`, `+` or `$` are not accepted.
            'aria-label' => $element === 'svg'
                && preg_match('~\A[\p{L}\p{M}\p{N}\p{P}\p{Zs}]++\z~u', $value) === 1,
            'd' => $element === 'path' && Geometry::isPath($value),
            'points' => in_array($element, ['polyline', 'polygon'], true) && Geometry::isPoints($value),
            'width', 'height' => in_array($element, ['svg', 'rect'], true) && Geometry::isLength($value, true),
            'x', 'y' => $element === 'rect' && Geometry::isLength($value),
            'cx', 'cy' => in_array($element, ['circle', 'ellipse'], true) && Geometry::isLength($value),
            'r' => $element === 'circle' && Geometry::isLength($value, true),
            'rx', 'ry' => in_array($element, ['ellipse', 'rect'], true) && Geometry::isLength($value, true),
            'x1', 'x2', 'y1', 'y2' => $element === 'line' && Geometry::isLength($value),
            'pathLength' => in_array($element, self::SHAPES, true) && Geometry::numberInRange($value, 0),
            'transform' => Geometry::isTransform($value),
            default => self::allowsDeclaration($name, $value),
        };
    }

    /**
     * Validates the nesting of two elements.
     *
     * Groups and shapes belong in the root or a group. Labels belong in the root, a group or a shape.
     *
     * @param string $parent Local name of the parent element.
     * @param string $child Local name of the child element.
     *
     * @return bool `true` if the parent keeps the child, `false` if the child and its subtree are discarded.
     */
    public static function allowsChild(string $parent, string $child): bool
    {
        if (in_array($child, self::LABELS, true)) {
            return in_array($parent, self::DRAWABLE, true);
        }

        return in_array($parent, self::CONTAINERS, true) && in_array($child, ['g', ...self::SHAPES], true);
    }

    /**
     * Validates a stylesheet declaration that a class rule may turn into a presentation attribute.
     *
     * The accepted properties are the paint, fill, stroke, opacity and `vector-effect` presentation attributes, with
     * the value grammar that {@see allowsAttribute()} applies to them on every element that accepts them. Geometry,
     * `transform` and any other property are not accepted from a stylesheet.
     *
     * @param string $property Lowercase property name.
     * @param string $value Declared value without surrounding whitespace.
     *
     * @return bool `true` if the declaration may become a presentation attribute, `false` otherwise.
     *
     * @see https://www.w3.org/TR/SVG2/styling.html#PresentationAttributes
     */
    public static function allowsDeclaration(string $property, string $value): bool
    {
        return match ($property) {
            'fill', 'stroke' => in_array(strtolower($value), self::COLORS, true)
                || preg_match('~\A\#(?:[a-fA-F0-9]{3,4}|[a-fA-F0-9]{6}|[a-fA-F0-9]{8})\z~', $value) === 1,
            'fill-rule', 'clip-rule' => in_array($value, ['nonzero', 'evenodd'], true),
            'opacity', 'fill-opacity', 'stroke-opacity' => Geometry::numberInRange($value, 0, 1),
            'stroke-width' => Geometry::isLength($value, true),
            'stroke-linecap' => in_array($value, ['butt', 'round', 'square'], true),
            'stroke-linejoin' => in_array($value, ['miter', 'round', 'bevel'], true),
            'stroke-miterlimit' => Geometry::numberInRange($value, 1),
            'stroke-dasharray' => $value === 'none' || Geometry::isDashArray($value),
            'stroke-dashoffset' => Geometry::isLength($value),
            'vector-effect' => in_array($value, ['none', 'non-scaling-stroke'], true),
            default => false,
        };
    }

    /**
     * Validates whether an element keeps its direct text.
     *
     * @param string $element Local name of the element.
     *
     * @return bool `true` for the `title` and `desc` labels, `false` otherwise.
     */
    public static function allowsText(string $element): bool
    {
        return in_array($element, self::LABELS, true);
    }
}
