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
        Schema::create('transaksi_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->string('jenis', 10)->index();
            $table->foreignId('pos_anggaran_id')->nullable()->constrained('pos_anggaran')->restrictOnDelete();
            $table->foreignId('pengajuan_id')->nullable()->unique()->constrained('pengajuan')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal')->index();
            $table->string('keterangan', 500);
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('pembalik_dari_id')->nullable()->constrained('transaksi_kas')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_kas');
    }
};
