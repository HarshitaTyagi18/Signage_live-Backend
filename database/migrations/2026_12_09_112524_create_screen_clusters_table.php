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
        Schema::create('screen_clusters', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 128)->unique();
            $table->string('location', 255)->nullable();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->text('content_url')->nullable();
            $table->string('content_type', 32)->nullable();
            $table->string('content_source', 32)->nullable();
            $table->string('content_state', 16)->default('unpublished');
            $table->unsignedBigInteger('content_version')->default(0);
            $table->timestamp('content_updated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('screen_clusters');
    }
};
