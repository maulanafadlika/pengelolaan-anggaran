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
        Schema::create('pos_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggaran_divisi_id')->constrained('anggaran_divisi')->restrictOnDelete();
            $table->foreignId('kategori_pos_id')->constrained('kategori_pos')->restrictOnDelete();
            $table->string('uraian', 255);
            $table->unsignedBigInteger('nominal');
            $table->unsignedBigInteger('realisasi')->default(0);
            $table->timestamps();

            $table->unique(['anggaran_divisi_id', 'kategori_pos_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pos_anggaran');
    }
};
