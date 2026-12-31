<?php

namespace App\Services\MapProcessing;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use RuntimeException;
use UnexpectedValueException;

class GraphExtractionService
{
    /**
     * @return array{
     *     nodes: list<array{id: string, x: int|float, y: int|float, locale?: string, floor?: string}>,
     *     edges: list<array{id?: string, from: string, to: string, weight?: int|float, status: string, geometry: array{x1: int|float, y1: int|float, x2: int|float, y2: int|float}, floor?: string}>
     * }
     */
    public function extract(string $svgPath): array
    {
        $document = $this->loadDocument($svgPath);
        $xpath = new DOMXPath($document);
        $routeGroups = $this->query(
            $xpath,
            "//*[local-name()='g' and contains(concat(' ', normalize-space(@class), ' '), ' percorsi ')]"
        );
        $nodes = [];
        $nodeIds = [];
        $edges = [];

        foreach ($routeGroups as $routeGroup) {
            if (! $routeGroup instanceof DOMElement) {
                continue;
            }

            $floor = $this->floorFor($routeGroup);
            $routeNodes = $this->query(
                $xpath,
                ".//*[local-name()='circle' and contains(concat(' ', normalize-space(@class), ' '), ' nodo ')]",
                $routeGroup
            );

            foreach ($routeNodes as $routeNode) {
                if (! $routeNode instanceof DOMElement) {
                    continue;
                }

                $id = $this->requiredAttribute($routeNode, 'id');

                if (isset($nodeIds[$id])) {
                    throw new UnexpectedValueException("The SVG contains duplicate graph node ID [{$id}].");
                }

                $nodeIds[$id] = true;
                $node = [
                    'id' => $id,
                    'x' => $this->numberAttribute($routeNode, 'cx'),
                    'y' => $this->numberAttribute($routeNode, 'cy'),
                ];

                if ($routeNode->hasAttribute('data-locale')) {
                    $node['locale'] = $routeNode->getAttribute('data-locale');
                }

                if ($floor !== null) {
                    $node['floor'] = $floor;
                }

                $nodes[] = $node;
            }

            $routeEdges = $this->query(
                $xpath,
                ".//*[local-name()='line' and contains(concat(' ', normalize-space(@class), ' '), ' arco ')]",
                $routeGroup
            );

            foreach ($routeEdges as $routeEdge) {
                if (! $routeEdge instanceof DOMElement) {
                    continue;
                }

                $edge = [
                    'from' => $this->requiredAttribute($routeEdge, 'data-da'),
                    'to' => $this->requiredAttribute($routeEdge, 'data-a'),
                ];

                if ($routeEdge->hasAttribute('id')) {
                    $edge['id'] = $this->requiredAttribute($routeEdge, 'id');
                }

                if ($routeEdge->hasAttribute('data-peso')) {
                    $edge['weight'] = $this->numberAttribute($routeEdge, 'data-peso');
                }

                $edge['status'] = $this->requiredAttribute($routeEdge, 'data-stato');
                $edge['geometry'] = [
                    'x1' => $this->numberAttribute($routeEdge, 'x1'),
                    'y1' => $this->numberAttribute($routeEdge, 'y1'),
                    'x2' => $this->numberAttribute($routeEdge, 'x2'),
                    'y2' => $this->numberAttribute($routeEdge, 'y2'),
                ];

                if ($floor !== null) {
                    $edge['floor'] = $floor;
                }

                $edges[] = $edge;
            }
        }

        foreach ($edges as $edge) {
            foreach (['from', 'to'] as $endpoint) {
                if (! isset($nodeIds[$edge[$endpoint]])) {
                    $edgeId = $edge['id'] ?? "{$edge['from']} -> {$edge['to']}";

                    throw new UnexpectedValueException(
                        "Graph edge [{$edgeId}] references missing node [{$edge[$endpoint]}]."
                    );
                }
            }
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
        ];
    }

    private function loadDocument(string $svgPath): DOMDocument
    {
        if (! is_file($svgPath) || ! is_readable($svgPath)) {
            throw new RuntimeException("Unable to read SVG document [{$svgPath}].");
        }

        $contents = file_get_contents($svgPath);

        if ($contents === false) {
            throw new RuntimeException("Unable to read SVG document [{$svgPath}].");
        }

        $document = new DOMDocument;
        $document->preserveWhiteSpace = true;
        $previousErrorHandling = libxml_use_internal_errors(true);

        try {
            libxml_clear_errors();
            $loaded = $document->loadXML($contents, LIBXML_NONET);
            $errors = libxml_get_errors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorHandling);
        }

        if (! $loaded) {
            $message = isset($errors[0]) ? trim($errors[0]->message) : 'Unknown XML parsing error.';

            throw new UnexpectedValueException("Invalid SVG document [{$svgPath}]: {$message}");
        }

        if ($document->documentElement?->localName !== 'svg') {
            throw new UnexpectedValueException("Document [{$svgPath}] does not have an SVG root element.");
        }

        return $document;
    }

    private function query(DOMXPath $xpath, string $expression, ?DOMNode $contextNode = null): DOMNodeList
    {
        $result = $contextNode === null
            ? $xpath->query($expression)
            : $xpath->query($expression, $contextNode);

        if ($result === false) {
            throw new RuntimeException("Unable to query SVG graph elements with [{$expression}].");
        }

        return $result;
    }

    private function floorFor(DOMElement $element): ?string
    {
        $ancestor = $element;

        while ($ancestor instanceof DOMElement) {
            if ($ancestor->hasAttribute('data-piano')) {
                return $ancestor->getAttribute('data-piano');
            }

            $ancestor = $ancestor->parentNode;
        }

        return null;
    }

    private function requiredAttribute(DOMElement $element, string $attribute): string
    {
        $value = trim($element->getAttribute($attribute));

        if ($value === '') {
            throw new UnexpectedValueException(
                "SVG graph element [{$element->localName}] is missing its [{$attribute}] attribute."
            );
        }

        return $value;
    }

    private function numberAttribute(DOMElement $element, string $attribute): int|float
    {
        $value = $this->requiredAttribute($element, $attribute);

        if (! is_numeric($value)) {
            throw new UnexpectedValueException(
                "SVG graph element [{$element->localName}] has a non-numeric [{$attribute}] attribute."
            );
        }

        $number = (float) $value;

        if (! is_finite($number)) {
            throw new UnexpectedValueException(
                "SVG graph element [{$element->localName}] has an invalid [{$attribute}] attribute."
            );
        }

        return floor($number) === $number ? (int) $number : $number;
    }
}
