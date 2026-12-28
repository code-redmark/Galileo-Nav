<?php

namespace App\Services;

use App\Models\Assignment;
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

        $classgroups = [];
        $classrooms = [];
        $assignments = [];

        foreach (get_object_vars($schedule) as $classgroupId => $days) {
            if ($classgroupId === '_warnings') {
                continue;
            }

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
                    $classrooms[$classroomId] = ['room_id' => $classroomId];
                    $assignments[] = [
                        'classgroup_id' => $classgroupId,
                        'day' => (int) $day,
                        'lesson_number' => (int) $lessonNumber,
                        'classroom_id' => $classroomId,
                    ];
                }
            }
        }

        DB::transaction(function () use ($classgroups, $classrooms, $assignments): void {
            Assignment::query()->delete();
            Classgroup::query()->delete();
            Classroom::query()->delete();

            if ($classgroups !== []) {
                Classgroup::query()->insert($classgroups);
            }

            if ($classrooms !== []) {
                Classroom::query()->insert(array_values($classrooms));
            }

            foreach (array_chunk($assignments, 200) as $assignmentChunk) {
                Assignment::query()->insert($assignmentChunk);
            }
        });

        return \count($assignments);
    }
}
