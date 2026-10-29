<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->restrictOnDelete();

            $table->unsignedBigInteger('used_quantity')->default(0);

            // استخدام dateTime يتفادى قيود MySQL/MariaDB الافتراضية للـ timestamp
            $table->dateTime('period_start')->nullable();
            $table->dateTime('period_end')->nullable();

            $table->timestamps();

            $table->unique(['subscription_id', 'feature_id', 'period_start'], 'usage_period_unique');

            $table->index('feature_id');
            $table->index('period_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_records');
    }
};