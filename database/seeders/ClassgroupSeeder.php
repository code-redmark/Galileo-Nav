<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassgroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('classgroups')->truncate();

        DB::table('classgroups')->insert([

            ['group_id' => '1A', 'section' => 'A', 'year' => 1],
            ['group_id' => '1B', 'section' => 'B', 'year' => 1],
            ['group_id' => '1C', 'section' => 'C', 'year' => 1],
            ['group_id' => '1D', 'section' => 'D', 'year' => 1],
            ['group_id' => '1E', 'section' => 'E', 'year' => 1],
            ['group_id' => '2A', 'section' => 'A', 'year' => 2],
            ['group_id' => '2B', 'section' => 'B', 'year' => 2],
            ['group_id' => '2C', 'section' => 'C', 'year' => 2],
            ['group_id' => '2D', 'section' => 'D', 'year' => 2],
            ['group_id' => '2E', 'section' => 'E', 'year' => 2],

            ['group_id' => '3A', 'section' => 'A', 'year' => 3],
            ['group_id' => '3B', 'section' => 'B', 'year' => 3],
            ['group_id' => '3C', 'section' => 'C', 'year' => 3],
            ['group_id' => '3D', 'section' => 'D', 'year' => 3],
            ['group_id' => '3E', 'section' => 'E', 'year' => 3],

            ['group_id' => '4A', 'section' => 'A', 'year' => 4],
            ['group_id' => '4B', 'section' => 'B', 'year' => 4],
            ['group_id' => '4C', 'section' => 'C', 'year' => 4],
            ['group_id' => '4D', 'section' => 'D', 'year' => 4],
            ['group_id' => '4E', 'section' => 'E', 'year' => 4],

            ['group_id' => '5A', 'section' => 'A', 'year' => 5],
            ['group_id' => '5B', 'section' => 'B', 'year' => 5],
            ['group_id' => '5C', 'section' => 'C', 'year' => 5],
            ['group_id' => '5D', 'section' => 'D', 'year' => 5],
            ['group_id' => '5E', 'section' => 'E', 'year' => 5],
        ]);
    }
}
