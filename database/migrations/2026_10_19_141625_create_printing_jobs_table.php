<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printing_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_code')->unique();
            $table->string('customer_name')->nullable();
            $table->string('job_description');
            $table->date('job_date');
            $table->timestamps();

            $table->index('job_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printing_jobs');
    }
};