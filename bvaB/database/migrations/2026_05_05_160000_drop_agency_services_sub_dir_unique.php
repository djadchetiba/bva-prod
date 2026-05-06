<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Must disable FK checks to drop the unique index that MySQL is using for the FK
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        Schema::table('agency_services', function (Blueprint $table) {
            $table->dropUnique('agency_services_sub_dir_unique');
            // Add a regular index so FK lookups stay fast
            $table->index('agency_sub_service_id', 'agency_services_sub_service_id_index');
        });

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        Schema::table('agency_services', function (Blueprint $table) {
            $table->dropIndex('agency_services_sub_service_id_index');
            $table->unique(['agency_id', 'agency_sub_service_id', 'direction'], 'agency_services_sub_dir_unique');
        });

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
};
