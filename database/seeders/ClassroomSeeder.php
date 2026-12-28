<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('classrooms')->truncate();

        DB::table('classrooms')->insert([
            ['room_id' => 'C47'],
            ['room_id' => 'C48'],
            ['room_id' => 'C49'],
            ['room_id' => 'C50'],
            ['room_id' => 'C51'],
            ['room_id' => 'C52'],
            ['room_id' => 'C53'],
            ['room_id' => 'C54'],
            ['room_id' => 'C55'],
            ['room_id' => 'C56'],
            ['room_id' => 'C57'],
            ['room_id' => 'C58'],
            ['room_id' => 'C59'],
            ['room_id' => 'C60'],
        ]);
    }
}
