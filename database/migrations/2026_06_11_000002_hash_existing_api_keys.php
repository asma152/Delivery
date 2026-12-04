<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Les clés API existantes ont été générées en base64 clair.
 * Désormais, seuls les hash SHA-256 sont stockés.
 *
 * SÉCURITÉ : on ne peut pas hasher les anciennes clés à la volée car on ne
 * connaît pas les valeurs brutes — on les RÉVOQUE et force une régénération.
 * Les expéditeurs ayant une clé active recevront un message de leur prestataire.
 *
 * Rollback : impossible de restaurer les clés en clair — on peut seulement
 * remettre la colonne à NULL (qui est déjà l'état après révocation).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Récupère toutes les clés non-null en PHP — compatible MySQL ET SQLite.
        // Un hash SHA-256 valide est exactement 64 caractères hexadécimaux [a-f0-9].
        // Toute valeur qui ne correspond pas est une ancienne clé en clair (base64) → révoquée.
        $idsToRevoke = DB::table('users')
            ->whereNotNull('api_key')
            ->pluck('api_key', 'id')
            ->filter(fn (string $key) => !preg_match('/^[a-f0-9]{64}$/', $key))
            ->keys()
            ->all();

        if (!empty($idsToRevoke)) {
            DB::table('users')
                ->whereIn('id', $idsToRevoke)
                ->update([
                    'api_key'              => null,
                    'api_enabled'          => false,
                    'api_key_generated_at' => null,
                ]);
        }

        $revoked = count($idsToRevoke);
        Log::warning("[Migration] {$revoked} clé(s) API en clair révoquées. Les expéditeurs doivent régénérer leur token.", [
            'reason' => 'Migration vers stockage hash SHA-256',
        ]);
    }

    public function down(): void
    {
        // Pas de rollback possible — les clés en clair ont disparu
        Log::warning('[Migration::down] Impossible de restaurer les anciennes clés API en clair.');
    }
};
