<?php

namespace Tests\Feature\Services\MapProcessing;

use App\Services\MapProcessing\GraphExtractionService;
use Tests\TestCase;

class GraphExtractionServiceTest extends TestCase
{
    public function test_extract_returns_nodes_edges_geometry_and_only_declared_weights(): void
    {
        $graph = app(GraphExtractionService::class)
            ->extract(base_path('tests/Fixtures/MapProcessing/centrale.svg'));

        $this->assertSame([
            'nodes' => [
                [
                    'id' => 'cen-n0-ingresso',
                    'x' => 10,
                    'y' => 20,
                    'locale' => 'cen-ingresso',
                    'floor' => '0',
                ],
                [
                    'id' => 'cen-n0-corridoio',
                    'x' => 30,
                    'y' => 20,
                    'floor' => '0',
                ],
                [
                    'id' => 'cen-n1-scale',
                    'x' => 5.5,
                    'y' => 6,
                    'locale' => 'cen-scale',
                    'floor' => '1',
                ],
            ],
            'edges' => [
                [
                    'from' => 'cen-n0-ingresso',
                    'to' => 'cen-n0-corridoio',
                    'id' => 'line1',
                    'weight' => 20,
                    'status' => 'piantina',
                    'geometry' => [
                        'x1' => 10,
                        'y1' => 20,
                        'x2' => 30,
                        'y2' => 20,
                    ],
                    'floor' => '0',
                ],
                [
                    'from' => 'cen-n0-corridoio',
                    'to' => 'cen-n1-scale',
                    'id' => 'line2',
                    'status' => 'piantina',
                    'geometry' => [
                        'x1' => 30,
                        'y1' => 20,
                        'x2' => 5.5,
                        'y2' => 6,
                    ],
                ],
            ],
        ], $graph);
    }
}
