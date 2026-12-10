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
        Schema::table('devices', function (Blueprint $table): void {
            $table->foreignId('screen_cluster_id')->nullable()->after('id')->constrained('screen_clusters')->nullOnDelete();
            $table->timestamp('cluster_assigned_at')->nullable()->after('last_seen_at');
            $table->index(['screen_cluster_id', 'activated']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropForeign(['screen_cluster_id']);
            $table->dropIndex(['screen_cluster_id', 'activated']);
            $table->dropColumn(['screen_cluster_id', 'cluster_assigned_at']);
        });
    }
};
