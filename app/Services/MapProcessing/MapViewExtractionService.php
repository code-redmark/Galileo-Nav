<?php

namespace App\Services\MapProcessing;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use UnexpectedValueException;

class MapViewExtractionService
{
    public function extract(string $svgPath): string
    {
        $document = $this->loadDocument($svgPath);
        $xpath = new DOMXPath($document);
        $routeGroups = $xpath->query(
            "//*[local-name()='g' and contains(concat(' ', normalize-space(@class), ' '), ' percorsi ')]"
        );

        if ($routeGroups === false) {
            throw new RuntimeException("Unable to inspect SVG route groups in [{$svgPath}].");
        }

        $groupsToRemove = [];

        foreach ($routeGroups as $routeGroup) {
            if ($routeGroup instanceof DOMElement) {
                $groupsToRemove[] = $routeGroup;
            }
        }

        foreach ($groupsToRemove as $routeGroup) {
            $routeGroup->parentNode?->removeChild($routeGroup);
        }

        $content = $document->saveXML();

        if ($content === false) {
            throw new RuntimeException("Unable to serialize public SVG content from [{$svgPath}].");
        }

        return $content;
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
}
