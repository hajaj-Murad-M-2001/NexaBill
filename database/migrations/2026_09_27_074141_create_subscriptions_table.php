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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            // كل مستخدم (حتى الفردي) إله team شخصي (personal_team = true) → مافي داعي لعمود user_id هون
            $table->foreignId('team_id')->constrained()->restrictOnDelete();

            // مرتبط بسعر محدد (عملة + دورة دفع) مش بالخطة مباشرة
            $table->foreignId('plan_price_id')->constrained()->restrictOnDelete();

            $table->string('status')->default('trialing');
            // trialing | active | past_due | paused | canceled | expired | incomplete
            // string بدل enum عشان تقدر تزيد حالات جديدة تجيك من بوابة الدفع بدون migration جديدة

            $table->unsignedInteger('quantity')->default(1); // عدد المقاعد لو التسعير Per-Seat

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();       // نهاية الدورة الحالية (current_period_end)
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('canceled_at')->nullable();

            // مزامنة مع بوابة الدفع - أساسي لمعالجة الـ Webhooks
            $table->string('gateway', 30)->nullable();          // stripe | paddle | paypal
            $table->string('gateway_subscription_id')->nullable()->unique();
            $table->string('gateway_customer_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};