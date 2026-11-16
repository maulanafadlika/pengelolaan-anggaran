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
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('divisi_id')->constrained('divisi')->restrictOnDelete();
            $table->foreignId('pos_anggaran_id')->constrained('pos_anggaran')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal_transaksi');
            $table->string('keterangan', 500);
            $table->string('status', 20)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan');
    }
};
