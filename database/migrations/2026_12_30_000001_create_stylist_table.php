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
        Schema::create('stylist', function (Blueprint $table) {
            $table->increments('id_stylist');
            $table->string('nama_stylist', 100);
            $table->string('no_hp', 20)->nullable();
            $table->string('foto')->nullable();
            // 1 = Senin sampai 7 = Minggu, dipisahkan koma
            $table->string('hari_kerja', 20)->default('1,2,3,4,5,6');
            $table->time('jam_mulai')->default('09:00');
            $table->time('jam_selesai')->default('19:00');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stylist');
    }
};
