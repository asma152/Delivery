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
        Schema::table('users', function (Blueprint $table) {
            // Mot de passe chiffré AES (via encrypt()) — lisible uniquement par l'admin.
            // NULL = compte créé avant cette migration ou modifié en dehors du panel admin.
            $table->text('password_plain_enc')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_plain_enc');
        });
    }
};
