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
        Schema::create('gaji', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->string('periode', 7);
            $table->bigInteger('pokok')->default(0);
            $table->bigInteger('tunjangan')->default(0);
            $table->bigInteger('potongan')->default(0);
            $table->bigInteger('total')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->unique(['karyawan_id', 'periode']);
            $table->index('periode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gaji');
    }
};
