<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp;

use DOMAttr;
use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMProcessingInstruction;

/**
 * @brief       ClaudetteMcp SVG cleaner.
 * @ingroup     ClaudetteMcp
 *
 * A SVG file is a XML document that can carry scripts, event handlers or links to other files.
 * Opened directly from the media library, such a file runs on the domain of the blog (XSS).
 * This cleaner keeps only drawing elements and attributes, and links inside the document.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class McpSvgCleaner
{
    /**
     * Maximum size of a SVG file, in bytes.
     */
    public const MAX_SIZE = 1048576;

    /**
     * Allowed elements (local names, SVG namespace).
     *
     * No script, foreignObject, image, animations (they can change links) or feImage (loads files).
     * A link element (a) is removed, its content is kept.
     *
     * @var     array<int, string>
     */
    public const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata', 'style',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textPath',
        'marker', 'linearGradient', 'radialGradient', 'stop', 'pattern', 'clipPath', 'mask',
        'filter', 'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feDisplacementMap',
        'feDropShadow', 'feFlood', 'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR', 'feGaussianBlur',
        'feMerge', 'feMergeNode', 'feMorphology', 'feOffset', 'feTile', 'feTurbulence',
    ];

    /**
     * Allowed attributes (names without namespace prefix, except xlink:href and xml:space).
     *
     * @var     array<int, string>
     */
    public const ATTRIBUTES = [
        // structure and geometry
        'id', 'class', 'style', 'transform', 'viewBox', 'preserveAspectRatio', 'version', 'width', 'height',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'fr', 'd', 'points', 'pathLength',
        'href', 'xlink:href', 'xml:space', 'lang', 'xml:lang',
        // painting
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap',
        'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-miterlimit', 'opacity', 'color',
        'paint-order', 'vector-effect', 'shape-rendering', 'text-rendering', 'visibility', 'display', 'overflow',
        'mix-blend-mode', 'isolation', 'clip-path', 'clip-rule', 'mask', 'filter',
        'marker-start', 'marker-mid', 'marker-end',
        // text
        'font-family', 'font-size', 'font-weight', 'font-style', 'font-variant', 'text-anchor', 'dominant-baseline',
        'alignment-baseline', 'baseline-shift', 'letter-spacing', 'word-spacing', 'text-decoration',
        'dx', 'dy', 'rotate', 'textLength', 'lengthAdjust', 'startOffset', 'method', 'spacing', 'side', 'writing-mode',
        // gradients, patterns, markers, masks
        'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'spreadMethod',
        'patternUnits', 'patternContentUnits', 'patternTransform', 'clipPathUnits', 'maskUnits', 'maskContentUnits',
        'markerWidth', 'markerHeight', 'markerUnits', 'refX', 'refY', 'orient',
        // filters
        'filterUnits', 'primitiveUnits', 'in', 'in2', 'result', 'stdDeviation', 'mode', 'type', 'values',
        'tableValues', 'slope', 'intercept', 'amplitude', 'exponent', 'operator', 'k1', 'k2', 'k3', 'k4',
        'flood-color', 'flood-opacity', 'radius', 'baseFrequency', 'numOctaves', 'seed', 'stitchTiles',
        'scale', 'xChannelSelector', 'yChannelSelector', 'color-interpolation-filters',
    ];

    private const NS_SVG = 'http://www.w3.org/2000/svg';

    /**
     * What was removed, for the report.
     *
     * @var     array<string, int>
     */
    private array $removed = [];

    /**
     * Clean a SVG document.
     *
     * @param   string  $svg    The SVG document
     *
     * @return  string  The cleaned SVG document
     *
     * @throws  McpToolException    If the document is not a SVG document
     */
    public function clean(string $svg): string
    {
        $this->removed = [];

        if (strlen($svg) > self::MAX_SIZE) {
            throw new McpToolException(sprintf('The SVG file is too big, the limit is %d bytes', self::MAX_SIZE));
        }

        // No document type: it is where entities (XXE, billion laughs) are declared
        if (stripos($svg, '<!DOCTYPE') !== false || stripos($svg, '<!ENTITY') !== false) {
            throw new McpToolException('A SVG file with a document type (DOCTYPE or ENTITY) is refused');
        }

        $use = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        // No LIBXML_NOENT (entities are never substituted), no network
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($use);

        $root = $doc->documentElement;
        if (!$ok || !$root instanceof DOMElement || $root->localName !== 'svg' || $root->namespaceURI !== self::NS_SVG) {
            throw new McpToolException('The file is not a valid SVG document (root element svg, namespace ' . self::NS_SVG . ')');
        }

        // Processing instructions (xml-stylesheet) and comments outside the root element
        foreach (iterator_to_array($doc->childNodes) as $node) {
            if ($node instanceof DOMProcessingInstruction || $node instanceof DOMComment) {
                $this->remove($node, $node instanceof DOMComment ? 'comment' : 'processing instruction');
            }
        }

        $this->cleanElement($root);

        $out = $doc->saveXML($root);
        if ($out === false || $out === '') {
            throw new McpToolException('The SVG file is empty once cleaned');
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $out . "\n";
    }

    /**
     * Get what was removed by the last clean, as "what (number)".
     *
     * @return  array<int, string>
     */
    public function removed(): array
    {
        $res = [];
        foreach ($this->removed as $what => $nb) {
            $res[] = $what . ($nb > 1 ? ' (' . $nb . ')' : '');
        }

        return $res;
    }

    private function cleanElement(DOMElement $element): void
    {
        // Attributes
        foreach (iterator_to_array($element->attributes) as $attr) {
            $name = $attr->prefix !== '' ? $attr->prefix . ':' . $attr->localName : (string) $attr->localName;
            if (!in_array($name, self::ATTRIBUTES, true)) {
                $this->removeAttribute($element, $attr, 'attribute ' . (str_starts_with(strtolower($name), 'on') ? 'on*' : $name));

                continue;
            }
            if (in_array($name, ['href', 'xlink:href'], true)) {
                // Only links inside the document
                if (!str_starts_with(trim($attr->value), '#')) {
                    $this->removeAttribute($element, $attr, 'link to another file');
                }

                continue;
            }
            if (!$this->safeValue($attr->value)) {
                $this->removeAttribute($element, $attr, 'unsafe value of ' . $name);
            }
        }

        // Children
        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if ($child->namespaceURI === self::NS_SVG && $child->localName === 'a') {
                    // Keep the drawing of a link, without the link
                    foreach (iterator_to_array($child->childNodes) as $grandchild) {
                        $element->insertBefore($grandchild, $child);
                    }
                    $this->remove($child, 'link element a (content kept)');
                    // Clean the moved children
                    $this->cleanElement($element);

                    return;
                }
                if ($child->namespaceURI !== self::NS_SVG || !in_array($child->localName, self::ELEMENTS, true)) {
                    $this->remove($child, 'element ' . $child->localName);

                    continue;
                }
                if ($child->localName === 'style' && !$this->safeValue($child->textContent)) {
                    $this->remove($child, 'unsafe style element');

                    continue;
                }
                $this->cleanElement($child);
            } elseif ($child instanceof DOMProcessingInstruction || $child instanceof DOMComment) {
                $this->remove($child, $child instanceof DOMComment ? 'comment' : 'processing instruction');
            }
        }
    }

    /**
     * Check a value: no script, no import, url() only inside the document.
     */
    private function safeValue(string $value): bool
    {
        $value = strtolower((string) preg_replace('/[\s\x00-\x1f]+/', '', $value));
        if (str_contains($value, 'javascript:') || str_contains($value, 'expression(') || str_contains($value, '@import')) {
            return false;
        }

        if (preg_match_all('/url\(([^)]*)\)/', $value, $m)) {
            foreach ($m[1] as $url) {
                if (!str_starts_with(trim($url, '\'"'), '#')) {
                    return false;
                }
            }
        }

        return true;
    }

    private function remove(DOMNode $node, string $what): void
    {
        $node->parentNode?->removeChild($node);
        $this->removed[$what] = ($this->removed[$what] ?? 0) + 1;
    }

    private function removeAttribute(DOMElement $element, DOMAttr $attr, string $what): void
    {
        $element->removeAttributeNode($attr);
        $this->removed[$what] = ($this->removed[$what] ?? 0) + 1;
    }
}
