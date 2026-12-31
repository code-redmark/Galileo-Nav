<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_explains_when_no_classgroups_are_configured(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('No classgroups are available yet.')
            ->assertSee('Look up a classroom to view its floor plan');
    }

    public function test_classroom_lookup_returns_the_assignment_for_today(): void
    {
        $this->travelTo('2026-12-28 10:00:00');

        DB::table('classgroups')->insert([
            'group_id' => '1A',
            'section' => 'A',
            'year' => 1,
        ]);
        DB::table('buildings')->insert([
            'building_id' => 1,
            'name' => 'centrale',
        ]);
        DB::table('classrooms')->insert([
            ['room_id' => 'C25', 'building_id' => 1],
            ['room_id' => 'C26', 'building_id' => 1],
        ]);
        DB::table('assignments')->insert([
            [
                'classgroup_id' => '1A',
                'day' => 1,
                'lesson_number' => 3,
                'classroom_id' => 'C25',
            ],
            [
                'classgroup_id' => '1A',
                'day' => 2,
                'lesson_number' => 3,
                'classroom_id' => 'C26',
            ],
        ]);

        $response = $this->post(route('home.lookup'), [
            'classgroup_id' => '1A',
            'lesson_number' => 3,
        ]);

        $response->assertOk()
            ->assertSee('Current lesson number')
            ->assertSee('C25')
            ->assertSee('Building: centrale')
            ->assertSee('data-classroom-map-panel', false)
            ->assertSee('data-building="centrale"', false)
            ->assertSee('data-classroom-id="C25"', false)
            ->assertSee('data-svg-url="'.e(asset('storage/maps/centrale_pub.svg')).'"', false)
            ->assertSee('data-graph-url="'.e(route('maps.graph', ['building' => 'centrale'])).'?expires=', false)
            ->assertSee('&amp;signature=', false)
            ->assertSee('data-map-floor-selector', false)
            ->assertSessionHas('authorized_map_graph_building', 'centrale')
            ->assertDontSee('C26')
            ->assertSee('Monday, December 28')
            ->assertValid();
    }

    public function test_classroom_lookup_uses_the_selected_building_for_map_urls(): void
    {
        $this->travelTo('2026-12-28 10:00:00');

        DB::table('classgroups')->insert([
            'group_id' => '1A',
            'section' => 'A',
            'year' => 1,
        ]);
        DB::table('buildings')->insert([
            'building_id' => 1,
            'name' => 'succursale',
        ]);
        DB::table('classrooms')->insert([
            'room_id' => 'S0',
            'building_id' => 1,
        ]);
        DB::table('assignments')->insert([
            'classgroup_id' => '1A',
            'day' => 1,
            'lesson_number' => 3,
            'classroom_id' => 'S0',
        ]);

        $response = $this->post(route('home.lookup'), [
            'classgroup_id' => '1A',
            'lesson_number' => 3,
        ]);

        $response->assertOk()
            ->assertSee('data-classroom-map-panel', false)
            ->assertSee('data-building="succursale"', false)
            ->assertSee('data-svg-url="'.e(asset('storage/maps/succursale_pub.svg')).'"', false)
            ->assertSee('data-graph-url="'.e(route('maps.graph', ['building' => 'succursale'])).'?expires=', false)
            ->assertSee('&amp;signature=', false)
            ->assertSessionHas('authorized_map_graph_building', 'succursale');
    }

    public function test_classroom_lookup_reports_when_no_assignment_exists_for_today(): void
    {
        $this->travelTo('2026-12-28 10:00:00');

        DB::table('classgroups')->insert([
            'group_id' => '1A',
            'section' => 'A',
            'year' => 1,
        ]);
        DB::table('buildings')->insert([
            'building_id' => 1,
            'name' => 'centrale',
        ]);
        DB::table('classrooms')->insert([
            'room_id' => 'C25',
            'building_id' => 1,
        ]);
        DB::table('assignments')->insert([
            'classgroup_id' => '1A',
            'day' => 2,
            'lesson_number' => 3,
            'classroom_id' => 'C25',
        ]);

        $response = $this->post(route('home.lookup'), [
            'classgroup_id' => '1A',
            'lesson_number' => 3,
        ]);

        $response->assertOk()
            ->assertSee('No classroom assignment found')
            ->assertDontSee('Your classroom')
            ->assertSessionMissing('authorized_map_graph_building');
    }
}
