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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_type_id')->constrained();
            $table->foreignId('status_id')->constrained('task_statuses');
            $table->foreignId('user_id')->constrained(); 
            $table->foreignId('field_id')->constrained();
            $table->foreignId('vehicle_id')->nullable()->constrained(); 
            $table->foreignId('implement_id')->nullable()->constrained();
            
            $table->dateTime('planned_start');
            $table->dateTime('planned_end')->nullable();
            $table->dateTime('actual_start')->nullable();
            $table->dateTime('actual_end')->nullable();
            
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
