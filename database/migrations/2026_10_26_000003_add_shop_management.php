<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
            $table->timestamps();
        });
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('actor_name');
            $table->string('actor_email')->nullable();
            $table->string('action', 60);
            $table->string('subject')->nullable();
            $table->text('summary');
            $table->json('changes')->nullable();
            $table->timestamps();
            $table->index(['created_at', 'id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('shop_settings');
    }
};
