<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usage_records', function (Blueprint $table) {
            $table->string('period_type', 20)
                ->default('billing')
                ->after('period_end');

            $table->index(
                ['subscription_id', 'feature_id', 'period_type'],
                'usage_records_period_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('usage_records', function (Blueprint $table) {
            $table->dropIndex('usage_records_period_type_index');
            $table->dropColumn('period_type');
        });
    }
};
