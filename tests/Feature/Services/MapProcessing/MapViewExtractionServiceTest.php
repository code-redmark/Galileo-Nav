<?php

namespace Tests\Feature\Services\MapProcessing;

use App\Services\MapProcessing\MapViewExtractionService;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use UnexpectedValueException;

class MapViewExtractionServiceTest extends TestCase
{
    public function test_extract_removes_route_groups_and_preserves_other_svg_content(): void
    {
        $content = app(MapViewExtractionService::class)
            ->extract(base_path('tests/Fixtures/MapProcessing/centrale.svg'));

        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($content, LIBXML_NONET));
        $xpath = new DOMXPath($document);

        $this->assertSame(0, $xpath->query(
            "//*[local-name()='g' and contains(concat(' ', normalize-space(@class), ' '), ' percorsi ')]"
        )->length);
        $this->assertSame(1, $xpath->query("//*[@id='cen-piazzale']")->length);
        $this->assertSame(1, $xpath->query("//*[@id='map-title']")->length);
        $this->assertSame(1, $xpath->query("//*[@id='map-metadata']")->length);
        $this->assertSame('centrale', $document->documentElement?->getAttribute('data-sede'));
    }

    public function test_extract_throws_when_the_svg_is_invalid(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('maps/invalid.svg', '<svg>');
        $svgPath = Storage::disk('local')->path('maps/invalid.svg');

        $this->expectException(UnexpectedValueException::class);

        app(MapViewExtractionService::class)->extract($svgPath);
    }
}
