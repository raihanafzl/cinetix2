<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kelompok metode pembayaran pilihan user (ewallet / bank_transfer).
     * Kolom method tetap berisi payment_type akhir dari notifikasi Midtrans.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('channel', 20)->nullable()->after('method');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('channel');
        });
    }
};
