<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tank_id')
                  ->nullable()
                  ->constrained('tanks')
                  ->nullOnDelete()
                  ->comment('Tangki tempat spesies ditampung saat ini');
            $table->string('slug')->unique()->comment('URL-friendly identifier');
            $table->string('local_name')->comment('Nama lokal/umum spesies');
            $table->string('scientific_name')->index()->comment('Nama ilmiah (Latin binomial)');
            $table->json('taxonomy')->nullable()
                  ->comment('Klasifikasi taksonomi JSON: kingdom, phylum, class, order, family, genus, species');
            $table->enum('conservation_status', [
                'dilindungi',
                'tidak_dilindungi',
                'invasif',
                'cites_appendix_1',
                'cites_appendix_2',
            ])->default('tidak_dilindungi')
              ->comment('Status konservasi dan regulasi');
            $table->enum('quarantine_status', [
                'sehat',
                'observasi',
                'karantina_ketat',
            ])->default('sehat')
              ->comment('Status karantina saat ini');
            $table->json('ideal_water_params')->nullable()
                  ->comment('Parameter air ideal JSON: min_temp, max_temp, min_ph, max_ph, salinity');
            $table->text('description')->nullable()
                  ->comment('Deskripsi morfologi dan habitat alami');
            $table->text('biosecurity_notes')->nullable()
                  ->comment('Catatan biosekuriti, HPIK, dan regulasi');
            $table->unsignedInteger('specimen_count')->default(1)
                  ->comment('Jumlah individu spesimen dalam tangki');
            $table->date('quarantine_start_date')->nullable()
                  ->comment('Tanggal mulai masa karantina');
            $table->string('qr_code_path')->nullable()
                  ->comment('Path file QR Code relatif terhadap storage');
            $table->foreignId('updated_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->comment('Petugas terakhir yang mengubah data');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};
