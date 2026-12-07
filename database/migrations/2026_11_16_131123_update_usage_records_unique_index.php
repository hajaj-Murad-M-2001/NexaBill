
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usage_records', function (Blueprint $table) {
            $table->dropUnique('usage_period_unique');

            $table->unique(
                ['subscription_id', 'feature_id', 'period_start', 'period_type'],
                'usage_period_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('usage_records', function (Blueprint $table) {
            $table->dropUnique('usage_period_unique');

            $table->unique(
                ['subscription_id', 'feature_id', 'period_start'],
                'usage_period_unique'
            );
        });
    }
};
