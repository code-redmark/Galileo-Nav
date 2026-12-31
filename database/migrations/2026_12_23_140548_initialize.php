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
        Schema::create('buildings', function (Blueprint $table) {
            $table->id('building_id');
            $table->string('name')->unique();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->string('room_id')->primary();
            $table->foreignId('building_id')->constrained('buildings', 'building_id');
        });

        Schema::create('classgroups', function (Blueprint $table) {
            $table->string('group_id')->primary();
            $table->char('section', 1);
            $table->integer('year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('classgroups');
        Schema::dropIfExists('buildings');
    }
};
