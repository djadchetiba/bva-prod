us<?php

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
        // Convert existing keys to their human-readable labels
        $keyToName = [
            'rdv_alg1' => 'RDV ALG1',
            'rdv_alg2' => 'RDV ALG2',
            'rdv_alg3' => 'RDV ALG3',
            'rdv_alg4' => 'RDV ALG4',
            'hotel_reservation' => "RESERVATION D'HOTEL",
            'formulaire' => 'FORMULAIRE',
            'telex_billet_avion' => "TELEX/BILLET D'AVION",
            'plan_de_voyage' => 'PLAN DE VOYAGE',
            'invitation_pro' => 'INVITATION PRO',
        ];

        foreach (\App\Models\AgencyService::get() as $agencyService) {
            $oldKey = $agencyService->sub_service_key;
            $agencyService->sub_service_key = $keyToName[$oldKey] ?? $oldKey;
            $agencyService->saveQuietly();
        }

        Schema::table('agency_services', function (Blueprint $table) {
            $table->renameColumn('sub_service_key', 'name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agency_services', function (Blueprint $table) {
            $table->renameColumn('name', 'sub_service_key');
        });
    }
};
