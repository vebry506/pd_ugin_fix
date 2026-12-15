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
        Schema::create('karyawan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 120);
            $table->string('jabatan', 80);
            $table->string('telepon', 30)->nullable();
            $table->date('tgl_masuk');
            $table->bigInteger('gaji_pokok')->default(0);
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index('tgl_masuk');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
