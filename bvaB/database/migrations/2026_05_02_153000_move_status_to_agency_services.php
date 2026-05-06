<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add status to agency_services
        Schema::table('agency_services', function (Blueprint $table) {
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress')->after('price');
        });

        // Remove status from agencies
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress')->after('is_visible');
        });

        Schema::table('agency_services', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
