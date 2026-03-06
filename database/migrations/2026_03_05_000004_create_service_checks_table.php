<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // http, tcp, mysql, redis, elasticsearch, memcache
            $table->string('name');
            $table->string('host');
            $table->unsignedSmallInteger('port')->nullable();
            $table->json('config')->nullable(); // type-specific settings (url, method, credentials, etc.)
            $table->boolean('is_enabled')->default(true);
            $table->string('status')->default('unknown'); // unknown, up, down, degraded
            $table->timestamp('last_checked_at')->nullable();
            $table->unsignedInteger('last_response_time_ms')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamps();

            $table->index(['service_id', 'environment_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_checks');
    }
};
