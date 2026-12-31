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
use UnexpectedValueException;

class ClassgroupAssignmentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_synchronizes_classgroups_classrooms_and_assignments_to_the_schedule(): void
    {
        DB::table('buildings')->insert([
            ['building_id' => 1, 'name' => 'centrale'],
        ]);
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
            ['room_id' => 'C47', 'building_id' => 1],
            ['room_id' => 'C48', 'building_id' => 1],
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
                "classrooms": {
                    "C47": "succursale",
                    "S0": "succursale",
                    "C68": "centrale"
                },
                "assignments": {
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
        $importedAgainCount = app(ClassgroupAssignmentImportService::class)->import();

        $this->assertSame(4, $importedCount);
        $this->assertSame(4, $importedAgainCount);
        $this->assertDatabaseCount('assignments', 4);
        $this->assertDatabaseCount('buildings', 2);
        $this->assertDatabaseCount('classrooms', 3);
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
        $this->assertDatabaseHas('classrooms', [
            'room_id' => 'S0',
            'building_id' => 2,
        ]);
        $this->assertDatabaseHas('classrooms', [
            'room_id' => 'C47',
            'building_id' => 2,
        ]);
        $this->assertDatabaseMissing('classgroups', ['group_id' => '2B']);
        $this->assertDatabaseMissing('classrooms', ['room_id' => 'C48']);
    }

    public function test_import_rejects_unclassified_buildings_without_changing_existing_schedule(): void
    {
        DB::table('buildings')->insert(['building_id' => 1, 'name' => 'centrale']);
        DB::table('classgroups')->insert([
            'group_id' => '1A',
            'section' => 'A',
            'year' => 1,
        ]);
        DB::table('classrooms')->insert([
            'room_id' => 'C47',
            'building_id' => 1,
        ]);
        Assignment::query()->create([
            'classgroup_id' => '1A',
            'day' => 1,
            'lesson_number' => 1,
            'classroom_id' => 'C47',
        ]);

        Storage::fake('local');
        Storage::disk('local')->put('orari.json', <<<'JSON'
            {
                "classrooms": {
                    "C68": "L"
                },
                "assignments": {
                    "2B": {
                        "1": {
                            "1": "C68"
                        }
                    }
                }
            }
            JSON);

        try {
            app(ClassgroupAssignmentImportService::class)->import();
            $this->fail('The importer accepted an unclassified building.');
        } catch (UnexpectedValueException $exception) {
            $this->assertSame('Classroom [C68] has unclassified building [L].', $exception->getMessage());
        }

        $this->assertDatabaseCount('buildings', 1);
        $this->assertDatabaseHas('classgroups', ['group_id' => '1A']);
        $this->assertDatabaseHas('classrooms', ['room_id' => 'C47']);
        $this->assertDatabaseHas('assignments', ['classroom_id' => 'C47']);
    }

    public function test_import_reports_assignment_classrooms_missing_from_the_classrooms_section(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('orari.json', <<<'JSON'
            {
                "classrooms": {
                    "C47": "centrale"
                },
                "assignments": {
                    "1A": {
                        "1": {
                            "1": "C68"
                        }
                    }
                }
            }
            JSON);

        try {
            app(ClassgroupAssignmentImportService::class)->import();
            $this->fail('The importer accepted an assignment with no classroom mapping.');
        } catch (UnexpectedValueException $exception) {
            $this->assertSame(
                'Classrooms referenced in assignments are missing from the classrooms section: [C68].',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('buildings', 0);
        $this->assertDatabaseCount('classrooms', 0);
        $this->assertDatabaseCount('classgroups', 0);
        $this->assertDatabaseCount('assignments', 0);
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
