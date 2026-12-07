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
        Schema::create('team_users', function (Blueprint $table) {
            $table->id();

            // العلاقات الأجنبية مع حذف الربط تلقائياً عند حذف المستخدم أو الفريق
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // دور المستخدم داخل الفريق (مثلاً: admin, member, billing_manager)
            $table->string('role')->default('member');

            $table->timestamps();

            // 1. منع تكرار إضافة نفس المستخدم لنفس الفريق
            $table->unique(['team_id', 'user_id']);

            // 2. فهرس عكسي لتسريع جلب كافة الفرق التي ينتمي إليها مستخدم معين
            $table->index(['user_id', 'team_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_users');
    }
};
