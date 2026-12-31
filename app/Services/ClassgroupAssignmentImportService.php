<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Building;
use App\Models\Classgroup;
use App\Models\Classroom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use stdClass;
use UnexpectedValueException;

class ClassgroupAssignmentImportService
{
    private const string SCHEDULE_FILE = 'orari.json';

    /**
     * Import the schedule and replace the existing assignments.
     */
    public function import(): int
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::SCHEDULE_FILE)) {
            throw new RuntimeException('The assignment schedule file [orari.json] does not exist.');
        }

        $contents = $disk->get(self::SCHEDULE_FILE);

        if (! \is_string($contents)) {
            throw new RuntimeException('The assignment schedule file [orari.json] could not be read.');
        }

        $schedule = json_decode($contents, flags: JSON_THROW_ON_ERROR);

        if (! $schedule instanceof stdClass) {
            throw new UnexpectedValueException('The assignment schedule must be a JSON object.');
        }

        if (! isset($schedule->classrooms) || ! $schedule->classrooms instanceof stdClass) {
            throw new UnexpectedValueException('The schedule must contain a classrooms object.');
        }

        if (! isset($schedule->assignments) || ! $schedule->assignments instanceof stdClass) {
            throw new UnexpectedValueException('The schedule must contain an assignments object.');
        }

        $classroomBuildings = [];

        foreach (get_object_vars($schedule->classrooms) as $classroomId => $buildingName) {
            $classroomId = trim((string) $classroomId);

            if ($classroomId === '') {
                throw new UnexpectedValueException('The classrooms section contains an empty classroom code.');
            }

            if (! \is_string($buildingName) || trim($buildingName) === '') {
                throw new UnexpectedValueException("Classroom [{$classroomId}] must have a valid building.");
            }

            $buildingName = trim($buildingName);

            if ($buildingName === 'L') {
                throw new UnexpectedValueException("Classroom [{$classroomId}] has unclassified building [L].");
            }

            if (array_key_exists($classroomId, $classroomBuildings)) {
                throw new UnexpectedValueException("Classroom [{$classroomId}] is listed more than once.");
            }

            $classroomBuildings[$classroomId] = $buildingName;
        }

        $classgroups = [];
        $assignments = [];
        $referencedClassrooms = [];

        foreach (get_object_vars($schedule->assignments) as $classgroupId => $days) {
            if (! preg_match('/\A(?<year>[1-9])(?<section>[A-Z])\z/', $classgroupId, $matches)) {
                throw new UnexpectedValueException("Invalid classgroup ID [{$classgroupId}] in schedule.");
            }

            if (! $days instanceof stdClass) {
                throw new UnexpectedValueException("The schedule for classgroup [{$classgroupId}] must be an object.");
            }

            $classgroups[] = [
                'group_id' => $classgroupId,
                'section' => $matches['section'],
                'year' => (int) $matches['year'],
            ];

            foreach (get_object_vars($days) as $day => $lessons) {
                if (! ctype_digit((string) $day) || (int) $day < 1 || (int) $day > 7) {
                    throw new UnexpectedValueException("Invalid day [{$day}] for classgroup [{$classgroupId}].");
                }

                if (! $lessons instanceof stdClass) {
                    throw new UnexpectedValueException("Lessons for classgroup [{$classgroupId}] on day [{$day}] must be an object.");
                }

                foreach (get_object_vars($lessons) as $lessonNumber => $classroomId) {
                    if (! ctype_digit((string) $lessonNumber) || (int) $lessonNumber < 1) {
                        throw new UnexpectedValueException("Invalid lesson number [{$lessonNumber}] for classgroup [{$classgroupId}].");
                    }

                    if (! \is_string($classroomId) || trim($classroomId) === '') {
                        throw new UnexpectedValueException("Invalid classroom for classgroup [{$classgroupId}] on day [{$day}], lesson [{$lessonNumber}].");
                    }

                    $classroomId = trim($classroomId);
                    $referencedClassrooms[$classroomId] = true;
                    $assignments[] = [
                        'classgroup_id' => $classgroupId,
                        'day' => (int) $day,
                        'lesson_number' => (int) $lessonNumber,
                        'classroom_id' => $classroomId,
                    ];
                }
            }
        }

        $missingClassrooms = array_diff_key($referencedClassrooms, $classroomBuildings);

        if ($missingClassrooms !== []) {
            $missingClassroomIds = implode(', ', array_keys($missingClassrooms));

            throw new UnexpectedValueException(
                "Classrooms referenced in assignments are missing from the classrooms section: [{$missingClassroomIds}]."
            );
        }

        DB::transaction(function () use ($classgroups, $classroomBuildings, $assignments): void {
            $buildingIdsByName = [];

            foreach (array_unique(array_values($classroomBuildings)) as $buildingName) {
                $building = Building::query()->firstOrCreate(['name' => $buildingName]);
                $buildingIdsByName[$buildingName] = $building->building_id;
            }

            Assignment::query()->delete();
            Classgroup::query()->delete();

            if ($classgroups !== []) {
                Classgroup::query()->insert($classgroups);
            }

            $classrooms = [];

            foreach ($classroomBuildings as $classroomId => $buildingName) {
                $classrooms[] = [
                    'room_id' => $classroomId,
                    'building_id' => $buildingIdsByName[$buildingName],
                ];
            }

            if ($classrooms !== []) {
                Classroom::query()->upsert($classrooms, ['room_id'], ['building_id']);
                Classroom::query()->whereNotIn('room_id', array_keys($classroomBuildings))->delete();
            } else {
                Classroom::query()->delete();
            }

            foreach (array_chunk($assignments, 200) as $assignmentChunk) {
                Assignment::query()->insert($assignmentChunk);
            }
        });

        return \count($assignments);
    }
}
