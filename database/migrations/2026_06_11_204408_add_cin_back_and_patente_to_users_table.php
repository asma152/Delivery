<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'cin_back_document_path')) {
                $table->string('cin_back_document_path')->nullable()->after('cin_document_path');
            }
            if (!Schema::hasColumn('users', 'patente_document_path')) {
                $table->string('patente_document_path')->nullable()->after('cin_back_document_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = ['cin_back_document_path', 'patente_document_path'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
