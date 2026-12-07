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
        Schema::create('features', function (Blueprint $table) {
            $table->id();

            $table->string('code')->unique(); // max_projects, storage_gb, priority_support...
            $table->string('name');           // "عدد المشاريع" - يُعرض على Pricing Card
            $table->string('unit')->nullable(); // GB, seats, requests... null لو عدّاد بسيط بدون وحدة

            // فيه استهلاك متراكم بيتسجل بمرور الوقت (API calls شهرياً) مقابل حد ثابت يتغير فوراً (عدد المشاريع الحالي)
            $table->boolean('is_metered')->default(false);

            // ميزة Boolean (نعم/لا مثل "دعم أولوية") بدل قيمة رقمية
            $table->boolean('is_boolean')->default(false);

            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
