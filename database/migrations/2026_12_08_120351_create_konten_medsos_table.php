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
        Schema::create('konten_medsos', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('platform', 40);
            $table->string('judul', 180);
            $table->string('status', 30)->default('rencana');
            $table->unsignedBigInteger('jangkauan')->default(0);
            $table->string('link', 500)->nullable();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('platform');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('konten_medsos');
    }
};
