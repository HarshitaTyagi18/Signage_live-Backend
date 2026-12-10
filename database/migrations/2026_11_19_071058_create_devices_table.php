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
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 128)->unique();
            $table->string('code', 16)->nullable()->index();
            $table->timestamp('code_expires_at')->nullable();
            $table->boolean('activated')->default(false);
            $table->string('token', 64)->nullable()->unique();
            $table->text('content_url')->nullable();
            $table->string('content_type', 32)->nullable();
            $table->timestamp('content_updated_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
