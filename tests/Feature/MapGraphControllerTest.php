<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MapGraphControllerTest extends TestCase
{
    public function test_signed_authorized_request_returns_the_private_graph_as_json(): void
    {
        Storage::fake('local');
        $graph = [
            'nodes' => [
                ['id' => 'node-1', 'x' => 12, 'y' => 34, 'floor' => '0'],
            ],
            'edges' => [],
        ];
        Storage::disk('local')->put('graphs/centrale.json', json_encode($graph, JSON_THROW_ON_ERROR));
        $url = URL::temporarySignedRoute('maps.graph', now()->addMinutes(5), ['building' => 'centrale']);

        $this->withSession(['authorized_map_graph_building' => 'centrale'])
            ->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
            ->assertExactJson($graph);
    }

    public function test_graph_endpoint_rejects_unsigned_requests(): void
    {
        $this->withSession(['authorized_map_graph_building' => 'centrale'])
            ->get(route('maps.graph', ['building' => 'centrale']))
            ->assertForbidden();
    }

    public function test_graph_endpoint_rejects_signed_requests_for_an_unselected_building(): void
    {
        $url = URL::temporarySignedRoute('maps.graph', now()->addMinutes(5), ['building' => 'centrale']);

        $this->get($url)->assertForbidden();
    }

    public function test_graph_endpoint_rejects_path_traversal_building_names(): void
    {
        $this->withSession(['authorized_map_graph_building' => 'centrale'])
            ->get('/maps/..%2Fsecret/graph')
            ->assertNotFound();
    }

    public function test_graph_endpoint_returns_not_found_when_the_graph_file_is_missing(): void
    {
        Storage::fake('local');
        $url = URL::temporarySignedRoute('maps.graph', now()->addMinutes(5), ['building' => 'centrale']);

        $this->withSession(['authorized_map_graph_building' => 'centrale'])
            ->get($url)
            ->assertNotFound();
    }
}
