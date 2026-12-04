<?php

use App\Models\Depot;
use App\Models\TransferLoading;
use App\Models\TransferManifest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Correctif pour les manifestes delivery créés avec le bug depotRoutingCity().
 *
 * Le bug : la méthode depotRoutingCity() se basait sur le champ `region` des dépôts.
 * Certains dépôts (ex: Bizerte) avaient `region = "Sousse"` → le code pensait que
 * Bizerte = hub → créait les manifestes avec via_hub=false et destination_name=Sfax
 * au lieu de via_hub=true, destination_name='Sousse', final_destination_name='Sfax'.
 *
 * Cette migration corrige toutes les données existantes.
 */
return new class extends Migration
{
    private const HUB_CITY = 'Sousse';

    public function up(): void
    {
        // Trouver le dépôt hub (Sousse)
        $hubDepot = Depot::query()
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%sousse%'])
                  ->orWhereRaw('LOWER(region) = ?', ['sousse']);
            })
            ->first();

        if (!$hubDepot) {
            // Pas de dépôt Sousse trouvé — on ne peut pas corriger
            return;
        }

        // Trouver tous les manifestes delivery qui devraient être via_hub
        // Critère : dest != Sousse, et l'origine est un dépôt dont le displayLabel != Sousse
        $manifests = TransferManifest::query()
            ->where('manifest_type', 'delivery')
            ->whereRaw('LOWER(destination_name) != ?', ['sousse'])
            ->with(['originDepot'])
            ->get();

        foreach ($manifests as $manifest) {
            $originDepot = $manifest->originDepot;
            if (!$originDepot) {
                continue;
            }

            // Extraire la ville d'origine depuis le displayLabel (fiable)
            $label = $originDepot->displayLabel();
            $parts = explode(' - ', $label, 2);
            $originCity = trim(end($parts));

            $originNorm = $this->normalize($originCity);
            $destNorm   = $this->normalize($manifest->destination_name);
            $hubNorm    = $this->normalize(self::HUB_CITY);

            // Si l'origine ET la destination ne sont pas Sousse → devrait être via_hub
            if ($originNorm !== $hubNorm && $destNorm !== $hubNorm) {
                $finalDestName = $manifest->final_destination_name ?: $manifest->destination_name;

                DB::table('transfer_manifests')
                    ->where('id', $manifest->id)
                    ->update([
                        'via_hub'                => true,
                        'destination_name'       => self::HUB_CITY,
                        'destination_depot_id'   => $hubDepot->id,
                        'final_destination_name' => $finalDestName,
                        'updated_at'             => now(),
                    ]);

                // Corriger les loadings Leg 1 associés
                DB::table('transfer_loadings')
                    ->where('transfer_manifest_id', $manifest->id)
                    ->where('leg', 1)
                    ->whereRaw('LOWER(destination_name) != ?', ['sousse'])
                    ->update([
                        'destination_name'     => self::HUB_CITY,
                        'destination_depot_id' => $hubDepot->id,
                        'updated_at'           => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Pas de rollback possible (on ne sait pas quels manifestes étaient réellement directs)
    }

    private function normalize(string $value): string
    {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $value)));
    }
};
