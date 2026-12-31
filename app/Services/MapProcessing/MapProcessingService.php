<?php

namespace App\Services\MapProcessing;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class MapProcessingService
{
    public function __construct(
        private MapViewExtractionService $mapViewExtractionService,
        private GraphExtractionService $graphExtractionService
    ) {}

    public function process(string $building): void
    {
        if (preg_match('/\A[a-zA-Z0-9_-]+\z/', $building) !== 1) {
            throw new InvalidArgumentException('The building name may only contain letters, numbers, underscores, and hyphens.');
        }

        $localDisk = Storage::disk('local');
        $sourceFile = "maps/{$building}.svg";

        if (! $localDisk->exists($sourceFile)) {
            throw new RuntimeException("The source map [{$sourceFile}] does not exist on the local disk.");
        }

        $sourcePath = $localDisk->path($sourceFile);
        $publicSvg = $this->mapViewExtractionService->extract($sourcePath);
        $graph = $this->graphExtractionService->extract($sourcePath);
        $graphJson = json_encode(
            $graph,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        if (! $localDisk->put("graphs/{$building}.json", $graphJson)) {
            throw new RuntimeException("Unable to write graph [graphs/{$building}.json] to the local disk.");
        }

        if (! Storage::disk('public')->put("maps/{$building}_pub.svg", $publicSvg)) {
            throw new RuntimeException("Unable to write public map [maps/{$building}_pub.svg] to the public disk.");
        }
    }
}
