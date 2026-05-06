<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add agency_service_id foreign key
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('agency_service_id')->nullable()->after('order_id')->constrained('agency_services')->cascadeOnUpdate()->nullOnDelete();
        });

        // Update category enum to include agency categories
        DB::statement("ALTER TABLE transactions MODIFY COLUMN category ENUM('client_payment','supplier_payment','expense','other','agency_buy','agency_sell') NOT NULL");
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['agency_service_id']);
            $table->dropColumn('agency_service_id');
        });

        DB::statement("ALTER TABLE transactions MODIFY COLUMN category ENUM('client_payment','supplier_payment','expense','other') NOT NULL");
    }
};
