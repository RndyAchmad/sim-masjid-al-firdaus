<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zakat_transactions', function (Blueprint $table) {
            // Zakat Fitrah dalam bentuk uang (jika tidak bayar beras)
            $table->unsignedBigInteger('fitrah_cash_amount')->default(0)->after('fitrah_rice_kg');

            // Detail Zakat Harta (Maal)
            $table->string('mal_type', 100)->nullable()->after('mal_cash_amount');
            $table->unsignedBigInteger('mal_asset_amount')->default(0)->after('mal_type');

            // Fidyah (kategori "dll.")
            $table->unsignedInteger('fidyah_days')->default(0)->after('infaq_cash_amount');
            $table->unsignedBigInteger('fidyah_cash_amount')->default(0)->after('fidyah_days');
        });
    }

    public function down(): void
    {
        Schema::table('zakat_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'fitrah_cash_amount',
                'mal_type',
                'mal_asset_amount',
                'fidyah_days',
                'fidyah_cash_amount',
            ]);
        });
    }
};