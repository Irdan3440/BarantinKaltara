<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')
                  ->constrained('species')
                  ->cascadeOnDelete()
                  ->comment('Spesies yang diperiksa');
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete()
                  ->comment('Petugas yang melakukan pemeriksaan');
            $table->decimal('temperature', 4, 1)
                  ->comment('Suhu air dalam derajat Celsius');
            $table->decimal('ph_level', 3, 1)
                  ->comment('Tingkat keasaman (pH) air');
            $table->enum('condition', ['sehat', 'lemas', 'sakit', 'mati'])
                  ->default('sehat')
                  ->comment('Kondisi kesehatan spesimen');
            $table->text('notes')->nullable()
                  ->comment('Catatan pemeriksaan harian opsional');
            $table->timestamp('checked_at')
                  ->comment('Waktu aktual pemeriksaan dilakukan');
            $table->timestamps();

            $table->index(['species_id', 'checked_at']);
            $table->index(['user_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_logs');
    }
};
