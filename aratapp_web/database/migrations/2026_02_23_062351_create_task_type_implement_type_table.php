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
        Schema::create('task_type_implement_type', function (Blueprint $table) {
            $table->foreignId('task_type_id')->constrained()->onDelete('cascade');
            $table->foreignId('implement_type_id')->constrained()->onDelete('cascade');
            $table->primary(['task_type_id', 'implement_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_type_implement_type');
    }
};
