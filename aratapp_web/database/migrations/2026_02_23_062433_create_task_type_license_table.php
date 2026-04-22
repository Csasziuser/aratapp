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
        Schema::create('task_type_license', function (Blueprint $table) {
            $table->foreignId('task_type_id')->constrained()->onDelete('cascade');
            $table->foreignId('license_type_id')->constrained('licenses', 'id')->onDelete('cascade');
            $table->primary(['task_type_id', 'license_type_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_type_license');
    }
};
