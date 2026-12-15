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
        Schema::create('transaksi', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('no_bukti', 60)->unique();
            $table->string('keterangan', 255);
            $table->string('jenis', 20);
            $table->string('kategori', 80);
            $table->bigInteger('jumlah');
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawan')->nullOnDelete();
            $table->foreignId('piutang_id')->nullable()->constrained('piutang')->nullOnDelete();
            $table->foreignId('utang_id')->nullable()->constrained('utang')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('jenis');
            $table->index('kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
