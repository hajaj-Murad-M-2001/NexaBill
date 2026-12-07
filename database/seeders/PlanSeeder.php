<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanPrice;

// 1. الخطة المجانية
$freePlan = Plan::firstOrCreate(
    ['slug' => 'free'],
    ['name' => 'مجانية', 'description' => 'الخطة الأساسية للاستخدام الفردي البسيط.', 'is_active' => true]
);
PlanPrice::firstOrCreate(
    ['plan_id' => $freePlan->id, 'price' => 0],
    ['billing_interval' => 'monthly', 'stripe_price_id' => null]
);

// 2. الخطة الاحترافية (Pro)
$proPlan = Plan::firstOrCreate(
    ['slug' => 'pro'],
    ['name' => 'احترافية', 'description' => 'مناسبة للمطورين والمشاريع الفردية المتقدمة.', 'is_active' => true]
);
PlanPrice::firstOrCreate(
    ['plan_id' => $proPlan->id, 'billing_interval' => 'monthly'],
    ['price' => 10.00, 'stripe_price_id' => 'price_pro_monthly'] // استبدل بـ Price ID الحقيقي من Stripe إن وجد
);
PlanPrice::firstOrCreate(
    ['plan_id' => $proPlan->id, 'billing_interval' => 'yearly'],
    ['price' => 100.00, 'stripe_price_id' => 'price_pro_yearly']
);

// 3. خطة الفرق (Teams)
$teamsPlan = Plan::firstOrCreate(
    ['slug' => 'teams'],
    ['name' => 'الفرق', 'description' => 'مخصصة لفرق العمل المشتركة مع صلاحيات متقدمة.', 'is_active' => true]
);
PlanPrice::firstOrCreate(
    ['plan_id' => $teamsPlan->id, 'billing_interval' => 'monthly'],
    ['price' => 29.00, 'stripe_price_id' => 'price_teams_monthly']
);
PlanPrice::firstOrCreate(
    ['plan_id' => $teamsPlan->id, 'billing_interval' => 'yearly'],
    ['price' => 290.00, 'stripe_price_id' => 'price_teams_yearly']
);
