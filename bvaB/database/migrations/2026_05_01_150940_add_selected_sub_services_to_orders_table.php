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
        if (! Schema::hasColumn('orders', 'selected_sub_services')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->json('selected_sub_services')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('orders', 'selected_sub_services')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('selected_sub_services');
            });
        }
    }
};
