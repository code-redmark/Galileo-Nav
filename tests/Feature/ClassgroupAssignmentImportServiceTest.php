<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Services\ClassgroupAssignmentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;
use Tests\TestCase;

class ClassgroupAssignmentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_synchronizes_classgroups_classrooms_and_assignments_to_the_schedule(): void
    {
        DB::table('classgroups')->insert([
            'group_id' => '1A',
            'section' => 'A',
            'year' => 1,
        ]);
        DB::table('classgroups')->insert([
            'group_id' => '2B',
            'section' => 'B',
            'year' => 2,
        ]);
        DB::table('classrooms')->insert([
            ['room_id' => 'C47'],
            ['room_id' => 'C48'],
        ]);
        Assignment::query()->create([
            'classgroup_id' => '1A',
            'day' => 5,
            'lesson_number' => 7,
            'classroom_id' => 'C47',
        ]);
        Assignment::query()->create([
            'classgroup_id' => '2B',
            'day' => 5,
            'lesson_number' => 7,
            'classroom_id' => 'C48',
        ]);

        Storage::fake('local');
        Storage::disk('local')->put('orari.json', <<<'JSON'
            {
                "1A": {
                    "1": {
                        "1": "C47",
                        "2": "C47"
                    },
                    "3": {
                        "4": "S0"
                    }
                },
                "5T": {
                    "6": {
                        "7": "C68"
                    }
                },
                "_warnings": [
                    {
                        "class": "5T",
                        "day": "6",
                        "lesson": "7",
                        "issue": "Extra note"
                    }
                ]
            }
            JSON);

        $importedCount = app(ClassgroupAssignmentImportService::class)->import();

        $this->assertSame(4, $importedCount);
        $this->assertDatabaseCount('assignments', 4);
        $this->assertDatabaseHas('assignments', [
            'classgroup_id' => '1A',
            'day' => 3,
            'lesson_number' => 4,
            'classroom_id' => 'S0',
        ]);
        $this->assertDatabaseMissing('assignments', [
            'classgroup_id' => '1A',
            'day' => 5,
            'lesson_number' => 7,
        ]);
        $this->assertDatabaseHas('classgroups', [
            'group_id' => '5T',
            'section' => 'T',
            'year' => 5,
        ]);
        $this->assertDatabaseHas('classrooms', ['room_id' => 'C68']);
        $this->assertDatabaseMissing('classgroups', ['group_id' => '2B']);
        $this->assertDatabaseMissing('classrooms', ['room_id' => 'C48']);
    }

    public function test_import_throws_when_the_schedule_file_is_missing(): void
    {
        Storage::fake('local');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The assignment schedule file [orari.json] does not exist.');

        app(ClassgroupAssignmentImportService::class)->import();
    }

    public function test_import_throws_when_the_schedule_file_contains_invalid_json(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('orari.json', '{invalid json');

        $this->expectException(JsonException::class);

        app(ClassgroupAssignmentImportService::class)->import();
    }
}
