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
        // Kolom tambahan: transfer bank, ewallet, atau qris (belum ada di ERD proposal)
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('metode_pembayaran', 30)->nullable()->after('jenis_pembayaran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn('metode_pembayaran');
        });
    }
};
