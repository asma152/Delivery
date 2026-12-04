<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            // Destination finale (ex: Nabeul) vs destination_name = prochaine étape (Sousse)
            $table->string('final_destination_name')->nullable()->after('destination_name');
            $table->boolean('via_hub')->default(false)->after('final_destination_name');
            $table->tinyInteger('leg_number')->default(1)->after('via_hub'); // 1 = première étape, 2 = deuxième
        });
    }

    public function down(): void
    {
        Schema::table('transfer_manifests', function (Blueprint $table) {
            $table->dropColumn(['final_destination_name', 'via_hub', 'leg_number']);
        });
    }
};
