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
            ->assertSee('No classgroups are available yet.');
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
            ['room_id' => 'C47', 'building_id' => 1],
            ['room_id' => 'C48', 'building_id' => 1],
        ]);
        DB::table('assignments')->insert([
            [
                'classgroup_id' => '1A',
                'day' => 1,
                'lesson_number' => 3,
                'classroom_id' => 'C47',
            ],
            [
                'classgroup_id' => '1A',
                'day' => 2,
                'lesson_number' => 3,
                'classroom_id' => 'C48',
            ],
        ]);

        $response = $this->post(route('home.lookup'), [
            'classgroup_id' => '1A',
            'lesson_number' => 3,
        ]);

        $response->assertOk()
            ->assertSee('Current lesson number')
            ->assertSee('C47')
            ->assertSee('Building: centrale')
            ->assertDontSee('C48')
            ->assertSee('Monday, December 28')
            ->assertValid();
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
            'room_id' => 'C47',
            'building_id' => 1,
        ]);
        DB::table('assignments')->insert([
            'classgroup_id' => '1A',
            'day' => 2,
            'lesson_number' => 3,
            'classroom_id' => 'C47',
        ]);

        $response = $this->post(route('home.lookup'), [
            'classgroup_id' => '1A',
            'lesson_number' => 3,
        ]);

        $response->assertOk()
            ->assertSee('No classroom assignment found')
            ->assertDontSee('Your classroom');
    }
}
