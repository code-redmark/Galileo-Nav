<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Building;
use App\Models\Classgroup;
use App\Models\Classroom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_links_a_classgroup_and_classroom_for_a_lesson(): void
    {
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

        $assignment = Assignment::query()->create([
            'classgroup_id' => '1A',
            'day' => 1,
            'lesson_number' => 2,
            'classroom_id' => 'C47',
        ]);

        $this->assertSame('1A', $assignment->classgroup->group_id);
        $this->assertSame('C47', $assignment->classroom->room_id);
        $this->assertSame(1, $assignment->day);
        $this->assertSame(2, $assignment->lesson_number);
        $this->assertCount(1, Classgroup::query()->findOrFail('1A')->assignments);
        $classroom = Classroom::query()->findOrFail('C47');
        $building = Building::query()->findOrFail(1);

        $this->assertCount(1, $classroom->assignments);
        $this->assertSame('centrale', $classroom->building->name);
        $this->assertCount(1, $building->classrooms);
        $this->assertSame('centrale', $assignment->classroom->building->name);
    }
}
