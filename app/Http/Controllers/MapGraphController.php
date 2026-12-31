<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MapGraphController extends Controller
{
    public function show(Request $request, string $building): Response
    {
        if (preg_match('/\A[a-zA-Z0-9_-]+\z/', $building) !== 1) {
            abort(404);
        }

        if ($request->session()->get('authorized_map_graph_building') !== $building) {
            abort(403);
        }

        $graphPath = "graphs/{$building}.json";
        $disk = Storage::disk('local');

        if (! $disk->exists($graphPath)) {
            abort(404);
        }

        return response($disk->get($graphPath), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
