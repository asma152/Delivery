<?php

use App\Models\Depot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deuxième passe de correction : fixe destination_depot_id mal assigné.
 * La première migration avait utilisé une requête SQL directe qui trouvait Bizerte
 * (region=Sousse) au lieu du vrai dépôt Sousse.
 * Maintenant on utilise le displayLabel() pour identifier le bon dépôt.
 */
return new class extends Migration
{
    private const HUB_CITY = 'Sousse';

    public function up(): void
    {
        // Trouver le vrai dépôt Sousse via depotCityLabel (extrait du displayLabel)
        $hubDepot = $this->findHubDepot();

        if (!$hubDepot) {
            return;
        }

        // Corriger tous les manifestes via_hub dont destination_depot_id est incorrect
        DB::table('transfer_manifests')
            ->where('via_hub', true)
            ->where('manifest_type', 'delivery')
            ->whereRaw('LOWER(destination_name) = ?', [strtolower(self::HUB_CITY)])
            ->where('destination_depot_id', '!=', $hubDepot->id)
            ->update([
                'destination_depot_id' => $hubDepot->id,
                'updated_at'           => now(),
            ]);

        // Corriger les loadings Leg 1 dont destination_depot_id est incorrect
        DB::table('transfer_loadings')
            ->where('leg', 1)
            ->whereRaw('LOWER(destination_name) = ?', [strtolower(self::HUB_CITY)])
            ->where('destination_depot_id', '!=', $hubDepot->id)
            ->update([
                'destination_depot_id' => $hubDepot->id,
                'updated_at'           => now(),
            ]);
    }

    public function down(): void {}

    private function findHubDepot(): ?Depot
    {
        $hubNorm = strtolower(self::HUB_CITY);

        return Depot::query()->active()->get()->first(function (Depot $depot) use ($hubNorm) {
            // Utiliser displayLabel() : "DEP008 - sousse" → city = "sousse"
            $label  = $depot->displayLabel();
            $parts  = explode(' - ', $label, 2);
            $city   = strtolower(trim(end($parts)));

            if ($city === $hubNorm || str_contains($city, $hubNorm)) {
                return true;
            }

            // Fallback : nom du dépôt
            return strtolower(trim($depot->name)) === $hubNorm
                || str_contains(strtolower($depot->name), $hubNorm);
        });
    }
};
