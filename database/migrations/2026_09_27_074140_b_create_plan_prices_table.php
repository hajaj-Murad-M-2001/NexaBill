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
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();

            $table->decimal('price', 10, 2);
            $table->char('currency', 3)->default('USD'); // ISO 4217: USD, EUR, SAR...
            $table->string('billing_interval'); // monthly | yearly | weekly | quarterly
            $table->unsignedInteger('trial_period_days')->default(0);

            // للربط مع بوابات الدفع (Stripe/Paddle) بدل ما تعيد إنشاء المنتج يدوياً
            $table->string('gateway_price_id')->nullable();
            $table->string('gateway', 30)->nullable(); // stripe | paddle | paypal

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // ما يصير عندك سعرين لنفس الخطة بنفس العملة ونفس الدورة
            $table->unique(['plan_id', 'currency', 'billing_interval'], 'plan_price_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
