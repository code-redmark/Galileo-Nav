<?php

namespace Tests\Feature\Services\MapProcessing;

use App\Services\MapProcessing\MapProcessingService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class MapProcessingServiceTest extends TestCase
{
    public function test_process_writes_public_svg_and_private_graph_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('maps/centrale.svg', $this->fixtureContents());

        app(MapProcessingService::class)->process('centrale');

        Storage::disk('public')->assertExists('maps/centrale_pub.svg');
        Storage::disk('local')->assertExists('graphs/centrale.json');

        $publicSvg = Storage::disk('public')->get('maps/centrale_pub.svg');
        $this->assertStringContainsString('id="cen-piazzale"', $publicSvg);
        $this->assertStringContainsString('id="map-metadata"', $publicSvg);
        $this->assertStringNotContainsString('id="cen-piano-0-percorsi"', $publicSvg);

        $graph = json_decode(
            Storage::disk('local')->get('graphs/centrale.json'),
            true,
            flags: JSON_THROW_ON_ERROR
        );

        $this->assertCount(3, $graph['nodes']);
        $this->assertCount(2, $graph['edges']);
        $this->assertArrayNotHasKey('weight', $graph['edges'][1]);
    }

    public function test_process_throws_when_the_source_map_is_missing(): void
    {
        Storage::fake('local');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The source map [maps/centrale.svg] does not exist on the local disk.');

        app(MapProcessingService::class)->process('centrale');
    }

    public function test_process_rejects_building_names_that_could_escape_the_map_directory(): void
    {
        Storage::fake('local');

        $this->expectException(InvalidArgumentException::class);

        app(MapProcessingService::class)->process('../centrale');
    }

    public function test_process_throws_when_the_graph_cannot_be_written(): void
    {
        $localDisk = \Mockery::mock(FilesystemAdapter::class);
        $localDisk->shouldReceive('exists')->once()->with('maps/centrale.svg')->andReturnTrue();
        $localDisk->shouldReceive('path')
            ->once()
            ->with('maps/centrale.svg')
            ->andReturn(base_path('tests/Fixtures/MapProcessing/centrale.svg'));
        $localDisk->shouldReceive('put')
            ->once()
            ->with('graphs/centrale.json', \Mockery::type('string'))
            ->andReturnFalse();
        Storage::expects('disk')->once()->with('local')->andReturn($localDisk);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to write graph [graphs/centrale.json] to the local disk.');

        app(MapProcessingService::class)->process('centrale');
    }

    public function test_process_throws_when_the_public_map_cannot_be_written(): void
    {
        $localDisk = \Mockery::mock(FilesystemAdapter::class);
        $localDisk->shouldReceive('exists')->once()->with('maps/centrale.svg')->andReturnTrue();
        $localDisk->shouldReceive('path')
            ->once()
            ->with('maps/centrale.svg')
            ->andReturn(base_path('tests/Fixtures/MapProcessing/centrale.svg'));
        $localDisk->shouldReceive('put')
            ->once()
            ->with('graphs/centrale.json', \Mockery::type('string'))
            ->andReturnTrue();

        $publicDisk = \Mockery::mock(FilesystemAdapter::class);
        $publicDisk->shouldReceive('put')
            ->once()
            ->with('maps/centrale_pub.svg', \Mockery::type('string'))
            ->andReturnFalse();

        Storage::expects('disk')->once()->with('local')->andReturn($localDisk);
        Storage::expects('disk')->once()->with('public')->andReturn($publicDisk);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to write public map [maps/centrale_pub.svg] to the public disk.');

        app(MapProcessingService::class)->process('centrale');
    }

    private function fixtureContents(): string
    {
        $contents = file_get_contents(base_path('tests/Fixtures/MapProcessing/centrale.svg'));

        if ($contents === false) {
            throw new RuntimeException('Unable to read the map processing test fixture.');
        }

        return $contents;
    }
}
