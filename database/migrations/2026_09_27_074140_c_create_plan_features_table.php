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
        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();

            // null = Unlimited (يُستخدم لو الميزة رقمية، أي is_boolean = false على جدول features)
            $table->unsignedBigInteger('limit_value')->nullable();

            // يُستخدم لو الميزة من نوع is_boolean = true على جدول features
            $table->boolean('bool_value')->default(false);

            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            // ما تتكرر نفس الميزة مرتين لنفس الخطة
            $table->unique(['plan_id', 'feature_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_features');
    }
};
