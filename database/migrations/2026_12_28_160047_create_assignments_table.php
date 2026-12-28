<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('classgroup_id');
            $table->unsignedTinyInteger('day');
            $table->unsignedInteger('lesson_number');
            $table->string('classroom_id');

            $table->foreign('classgroup_id')->references('group_id')->on('classgroups');
            $table->foreign('classroom_id')->references('room_id')->on('classrooms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
