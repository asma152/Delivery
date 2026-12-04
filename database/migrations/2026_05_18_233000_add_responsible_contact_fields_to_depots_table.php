<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depots', function (Blueprint $table) {
            if (!Schema::hasColumn('depots', 'responsible_name')) {
                $table->string('responsible_name')->nullable()->after('responsible_user_id');
            }

            if (!Schema::hasColumn('depots', 'responsible_email')) {
                $table->string('responsible_email')->nullable()->after('responsible_name');
            }

            if (!Schema::hasColumn('depots', 'responsible_phone')) {
                $table->string('responsible_phone', 50)->nullable()->after('responsible_email');
            }
        });

        $depots = \App\Models\Depot::query()
            ->whereNull('responsible_name')
            ->whereNotNull('responsible_user_id')
            ->get();

        foreach ($depots as $depot) {
            $responsible = User::query()->find($depot->responsible_user_id);

            if (!$responsible) {
                continue;
            }

            $depot->forceFill([
                'responsible_name' => $responsible->name,
                'responsible_email' => $responsible->email,
                'responsible_phone' => $responsible->phone ?? $responsible->phone_number ?? null,
            ])->save();
        }
    }

    public function down(): void
    {
        Schema::table('depots', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('depots', 'responsible_name') ? 'responsible_name' : null,
                Schema::hasColumn('depots', 'responsible_email') ? 'responsible_email' : null,
                Schema::hasColumn('depots', 'responsible_phone') ? 'responsible_phone' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
