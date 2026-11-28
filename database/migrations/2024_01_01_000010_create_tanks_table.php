<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tanks', function (Blueprint $table) {
            $table->id();
            $table->string('tank_code')->unique()->comment('Kode unik tangki, e.g., AQ-01');
            $table->string('location')->comment('Lokasi zona tangki di area kantor');
            $table->enum('water_type', ['freshwater', 'marine', 'brackish'])
                  ->comment('Jenis air: tawar, laut, payau');
            $table->unsignedInteger('capacity_liters')->nullable()
                  ->comment('Kapasitas volume tangki dalam liter');
            $table->boolean('is_active')->default(true)
                  ->comment('Status operasional tangki');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tanks');
    }
};
