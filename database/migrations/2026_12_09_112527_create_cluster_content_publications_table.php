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
        Schema::create('cluster_content_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('screen_cluster_id')->constrained()->cascadeOnDelete();
            $table->string('action', 16);
            $table->text('content_url')->nullable();
            $table->string('content_type', 32)->nullable();
            $table->string('content_source', 32)->nullable();
            $table->unsignedBigInteger('content_version');
            $table->timestamp('published_at');
            $table->timestamps();
            $table->index(['screen_cluster_id', 'published_at'], 'cluster_publications_cluster_published_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cluster_content_publications');
    }
};
