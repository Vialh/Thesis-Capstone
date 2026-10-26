<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->uuid('request_key')->nullable()->unique();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recorded_by_name')->nullable();
        });
    }
    public function down(): void {
        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by_id');
            $table->dropUnique(['request_key']);
            $table->dropColumn(['request_key', 'recorded_by_name']);
        });
    }
};
