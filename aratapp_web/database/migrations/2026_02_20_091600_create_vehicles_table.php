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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_type_id')->constrained();
            $table->foreignId('status_id')->constrained('asset_statuses');
            $table->string('brand'); 
            $table->string('model'); 
            $table->string('license_plate')->unique(); 
            $table->string('vin_number')->unique(); 
            $table->integer('engine_power_hp')->unsigned(); 
            $table->integer('current_hours')->unsigned()->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
