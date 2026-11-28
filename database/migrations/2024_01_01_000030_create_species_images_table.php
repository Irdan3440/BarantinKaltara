<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')
                  ->constrained('species')
                  ->cascadeOnDelete()
                  ->comment('Spesies pemilik gambar');
            $table->string('image_path')->comment('Path file gambar relatif terhadap storage');
            $table->boolean('is_primary')->default(false)
                  ->comment('Apakah ini foto utama yang ditampilkan di katalog');
            $table->string('caption')->nullable()
                  ->comment('Keterangan/caption foto opsional');
            $table->timestamps();

            $table->index(['species_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species_images');
    }
};
