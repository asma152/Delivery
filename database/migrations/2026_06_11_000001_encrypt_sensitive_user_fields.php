<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Chiffre les données sensibles existantes dans la table users.
 *
 * Champs concernés :
 *  - social_security_number  (NSS)
 *  - bank_account_number     (IBAN / compte bancaire)
 *
 * Stratégie : si la valeur n'est pas déjà chiffrée (tentative de déchiffrement),
 * on la chiffre avec Crypt::encryptString() — identique au cast `encrypted` de Laravel.
 * Rollback : décrypte toutes les valeurs et remet le texte clair.
 */
return new class extends Migration
{
    private array $fields = [
        'social_security_number',
        'bank_account_number',
    ];

    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('social_security_number')
            ->orWhereNotNull('bank_account_number')
            ->orderBy('id')
            ->each(function (object $user) {
                $updates = [];

                foreach ($this->fields as $field) {
                    $raw = $user->{$field} ?? null;

                    if ($raw === null || $raw === '') {
                        continue;
                    }

                    // Déjà chiffré ? On ne rechiffre pas
                    if ($this->isEncrypted($raw)) {
                        continue;
                    }

                    $updates[$field] = Crypt::encryptString((string) $raw);
                }

                if (!empty($updates)) {
                    DB::table('users')->where('id', $user->id)->update($updates);
                }
            });

        Log::info('[Migration] Chiffrement des champs sensibles users terminé.', ['fields' => $this->fields]);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereNotNull('social_security_number')
            ->orWhereNotNull('bank_account_number')
            ->orderBy('id')
            ->each(function (object $user) {
                $updates = [];

                foreach ($this->fields as $field) {
                    $raw = $user->{$field} ?? null;

                    if ($raw === null || $raw === '') {
                        continue;
                    }

                    if (!$this->isEncrypted($raw)) {
                        continue;
                    }

                    try {
                        $updates[$field] = Crypt::decryptString($raw);
                    } catch (\Throwable) {
                        // Impossible à déchiffrer — laisser en l'état
                    }
                }

                if (!empty($updates)) {
                    DB::table('users')->where('id', $user->id)->update($updates);
                }
            });
    }

    /**
     * Teste si une valeur semble déjà chiffrée par Laravel Crypt (format JSON base64).
     */
    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
};
