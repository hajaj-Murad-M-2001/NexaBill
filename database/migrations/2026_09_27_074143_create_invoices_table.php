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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            // restrict: سجل مالي/قانوني، ما ينحذف أبداً حتى لو انحذف الفريق
            $table->foreignId('team_id')->constrained()->restrictOnDelete();

            // nullable: ممكن فاتورة لمرة وحدة (Add-on شراء إضافي) مش مرتبطة باشتراك متجدد
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();

            $table->string('invoice_number')->unique();

            $table->string('status')->default('pending');
            // pending | paid | failed | refunded | void

            $table->char('currency', 3)->default('USD');

            // تفصيل المبلغ بدل رقم واحد - أساسي لعرض الضريبة والخصم بالفاتورة والامتثال الضريبي
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            // Snapshot وليس FK - يحافظ على القيمة التاريخية حتى لو تغيّر/انحذف الكوبون لاحقاً
            $table->string('coupon_code')->nullable();

            // الفترة يلي الفاتورة بتغطيها (مفيد للعرض وللتقارير الضريبية حسب الدولة)
            $table->timestamp('billing_period_start')->nullable();
            $table->timestamp('billing_period_end')->nullable();

            $table->timestamp('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();

            // لتخزين ملف PDF المولّد (على S3 أو أي storage) بدل توليده كل مرة
            $table->string('pdf_path')->nullable();

            // مزامنة مع بوابة الدفع
            $table->string('gateway', 30)->nullable();
            $table->string('gateway_invoice_id')->nullable()->unique();

            $table->timestamps();
            $table->softDeletes();

            $table->index('team_id');
            $table->index('status');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};