<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_channels', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // email, slack, telegram, discord, webhook
            $table->string('name');
            $table->json('config'); // {"to": "admin@example.com"} or {"webhook_url": "..."} etc.
            $table->boolean('is_enabled')->default(true);
            $table->boolean('notify_on_down')->default(true);
            $table->boolean('notify_on_recovery')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_channels');
    }
};
