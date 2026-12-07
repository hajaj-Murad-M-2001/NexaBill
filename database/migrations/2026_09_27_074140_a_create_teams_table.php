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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();

            // restrict بدل cascade: ما تسمح بحذف اليوزر إذا كان owner لفريق فيه بيانات/أعضاء
            // لازم نقل الملكية (transfer ownership) قبل الحذف
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();

            $table->string('name');
            $table->string('slug')->nullable()->unique(); // subdomain أو رابط عام للفريق: acme.yourapp.com

            // فريق شخصي تلقائي عند التسجيل (نمط Laravel Jetstream) مقابل فريق/مؤسسة حقيقية
            $table->boolean('personal_team')->default(false);

            $table->string('logo_path')->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'personal_team']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
