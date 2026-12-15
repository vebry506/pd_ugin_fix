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
        Schema::create('piutang', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('nama_pembeli', 150);
            $table->string('keterangan', 255)->nullable();
            $table->bigInteger('piutang_baru')->default(0);
            $table->bigInteger('cicilan')->default(0);
            $table->string('no_bukti', 60)->nullable();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('no_bukti');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('piutang');
    }
};
