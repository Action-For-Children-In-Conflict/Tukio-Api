<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the one-to-many champion assignment columns to girls.
     *
     * A champion can be assigned many girls, while each girl belongs to at most
     * one champion. created_by remains the separate audit field for who added
     * the record; champion_id is the assignment used for access control.
     */
    public function up(): void
    {
        Schema::table('girls', function (Blueprint $table) {
            $table->foreignId('champion_id')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->boolean('is_active')
                ->default(false)
                ->after('champion_id');

            $table->foreignId('assigned_by')
                ->nullable()
                ->after('is_active')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('assigned_at')
                ->nullable()
                ->after('assigned_by');

            $table->index(['champion_id', 'is_active']);
        });

        // Existing girls created by a champion are backfilled so they do not
        // disappear when access switches from created_by to champion_id.
        DB::table('girls')
            ->whereIn('created_by', DB::table('users')
                ->where('role', UserRole::CommunityChampion->value)
                ->pluck('id'))
            ->update([
                'champion_id' => DB::raw('created_by'),
                'is_active' => true,
                'assigned_at' => now(),
            ]);
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('girls', function (Blueprint $table) {
            $table->dropIndex(['champion_id', 'is_active']);
            $table->dropForeign(['champion_id']);
            $table->dropForeign(['assigned_by']);
            $table->dropColumn([
                'champion_id',
                'is_active',
                'assigned_by',
                'assigned_at',
            ]);
        });
    }
};
