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
        Schema::create('implements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('implement_type_id')->constrained();
            $table->foreignId('status_id')->constrained('asset_statuses');
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->unique(); 
            $table->integer('min_power_required_hp')->unsigned()->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('implements');
    }
};
