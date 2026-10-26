<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('user_email');
            $table->string('user_role', 30);
            $table->timestamp('signed_in_at')->index();
            $table->timestamp('signed_out_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'signed_in_at']);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('login_log_id')->nullable()->constrained('login_logs')->nullOnDelete();
            $table->string('cashier_name')->nullable();
            $table->string('cashier_email')->nullable();
            $table->string('cashier_role', 30)->nullable();
            $table->string('product_name')->nullable();
            $table->uuid('transaction_reference')->nullable()->index();
            $table->index(['user_id', 'sold_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'sold_at']);
            $table->dropConstrainedForeignId('login_log_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['transaction_reference']);
            $table->dropColumn(['cashier_name', 'cashier_email', 'cashier_role', 'product_name', 'transaction_reference']);
        });
        Schema::dropIfExists('login_logs');
    }
};
