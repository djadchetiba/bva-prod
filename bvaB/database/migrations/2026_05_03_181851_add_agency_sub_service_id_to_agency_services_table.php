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
        // Step 1: Add the new column (nullable, no FK yet) — if not already added
        if (!\DB::getSchemaBuilder()->hasColumn('agency_services', 'agency_sub_service_id')) {
            Schema::table('agency_services', function (Blueprint $table) {
                $table->unsignedBigInteger('agency_sub_service_id')->after('agency_id')->nullable();
                $table->text('notes')->nullable()->after('status');
            });
        }

        // Step 2: Migrate existing data — only if sub-service records don't exist yet
        $existingSubServices = \DB::table('agency_sub_services')->count();
        if ($existingSubServices === 0 && \DB::getSchemaBuilder()->hasColumn('agency_services', 'name')) {
            $existing = \DB::table('agency_services')
                ->select('agency_id', 'name', 'price')
                ->groupBy('agency_id', 'name', 'price')
                ->get();

            $subServiceMap = [];
            foreach ($existing as $row) {
                $id = \DB::table('agency_sub_services')->insertGetId([
                    'agency_id' => $row->agency_id,
                    'name' => $row->name,
                    'price' => $row->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $subServiceMap[$row->agency_id . '|' . $row->name . '|' . $row->price] = $id;
            }

            // Step 3: Update agency_services to reference the new sub-service records
            foreach (\DB::table('agency_services')->get() as $service) {
                $key = $service->agency_id . '|' . $service->name . '|' . $service->price;
                if (isset($subServiceMap[$key])) {
                    \DB::table('agency_services')->where('id', $service->id)->update([
                        'agency_sub_service_id' => $subServiceMap[$key],
                    ]);
                }
            }
        }

        // Step 4: Drop old columns, add FK and unique constraint — only if name column still exists
        if (\DB::getSchemaBuilder()->hasColumn('agency_services', 'name')) {
            Schema::table('agency_services', function (Blueprint $table) {
                $table->dropForeign(['agency_id']);
                $table->dropUnique('agency_service_unique');
                $table->dropColumn(['name', 'price']);
                $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
                $table->foreign('agency_sub_service_id')->references('id')->on('agency_sub_services')->cascadeOnDelete();
                $table->unique(['agency_id', 'agency_sub_service_id', 'direction'], 'agency_services_sub_dir_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agency_services', function (Blueprint $table) {
            $table->dropForeign(['agency_sub_service_id']);
            $table->dropUnique('agency_services_sub_dir_unique');
            $table->dropForeign(['agency_id']);
            $table->string('name')->after('agency_id');
            $table->integer('price')->default(0)->after('name');
            $table->unique(['agency_id', 'name', 'direction'], 'agency_service_unique');
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
            $table->dropColumn(['agency_sub_service_id', 'notes']);
        });
    }
};
