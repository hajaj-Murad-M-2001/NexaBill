<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء ميزات النظام
        $projectsFeature = Feature::firstOrCreate(
            ['code' => 'projects_limit'],
            ['name' => 'عدد المشاريع', 'is_metered' => false]
        );

        $apiCallsFeature = Feature::firstOrCreate(
            ['code' => 'api_calls'],
            ['name' => 'استدعاءات الـ API', 'is_metered' => true]
        );

        // 2. إنشاء الخطة المجانية Free Plan ($0)
        $freePlan = Plan::updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'مجانية',
                'description' => 'الخطة الأساسية للاستخدام الفردي والتجربة.',
                'sort_order' => 1,
                'is_featured' => false,
                'is_active' => true,
            ]
        );

        $freePlan->prices()->updateOrCreate(
            ['billing_interval' => 'monthly', 'price' => 0.00],
            ['currency' => 'USD', 'trial_period_days' => 0, 'is_active' => true]
        );

        $freePlan->planFeatures()->updateOrCreate(
            ['feature_id' => $projectsFeature->id],
            ['limit_value' => 3]
        );

        $freePlan->planFeatures()->updateOrCreate(
            ['feature_id' => $apiCallsFeature->id],
            ['limit_value' => 1000]
        );

        // 3. إنشاء الخطة الاحترافية Pro Plan ($10 شهرياً / $100 سنوياً)
        $proPlan = Plan::updateOrCreate(
            ['slug' => 'pro'],
            [
                'name' => 'احترافية',
                'description' => 'مناسبة للمطورين والمشاريع الفردية المتقدمة.',
                'sort_order' => 2,
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $proPlan->prices()->updateOrCreate(
            ['billing_interval' => 'monthly'],
            ['currency' => 'USD', 'price' => 10.00, 'trial_period_days' => 14, 'is_active' => true]
        );
        $proPlan->prices()->updateOrCreate(
            ['billing_interval' => 'yearly'],
            ['currency' => 'USD', 'price' => 100.00, 'trial_period_days' => 14, 'is_active' => true]
        );

        $proPlan->planFeatures()->updateOrCreate(
            ['feature_id' => $projectsFeature->id],
            ['limit_value' => 15]
        );
        $proPlan->planFeatures()->updateOrCreate(
            ['feature_id' => $apiCallsFeature->id],
            ['limit_value' => 25000]
        );

        // 4. إنشاء خطة الفرق Teams Plan ($29 شهرياً / $290 سنوياً)
        $teamsPlan = Plan::updateOrCreate(
            ['slug' => 'teams'],
            [
                'name' => 'الفرق',
                'description' => 'مخصصة لفرق العمل المشتركة مع صلاحيات واستخدام أعلى.',
                'sort_order' => 3,
                'is_featured' => false,
                'is_active' => true,
            ]
        );

        $teamsPlan->prices()->updateOrCreate(
            ['billing_interval' => 'monthly'],
            ['currency' => 'USD', 'price' => 29.00, 'trial_period_days' => 14, 'is_active' => true]
        );
        $teamsPlan->prices()->updateOrCreate(
            ['billing_interval' => 'yearly'],
            ['currency' => 'USD', 'price' => 290.00, 'trial_period_days' => 14, 'is_active' => true]
        );

        $teamsPlan->planFeatures()->updateOrCreate(
            ['feature_id' => $projectsFeature->id],
            ['limit_value' => null] // غير محدود
        );
        $teamsPlan->planFeatures()->updateOrCreate(
            ['feature_id' => $apiCallsFeature->id],
            ['limit_value' => 100000]
        );

        // 5. إنشاء حساب المشرف الخاص بك
        $user = User::updateOrCreate(
            ['email' => 'muradmohhajaj@gmail.com'],
            [
                'name' => 'Murad Hajaj',
                'password' => Hash::make('120192613'),
                'is_platform_admin' => true,
            ]
        );

        // 6. ربط الفريق الشخصي بالخطة المجانية
        $personalTeam = $user->personalTeam;
        if ($personalTeam && ! $personalTeam->subscriptions()->exists()) {
            $freePrice = $freePlan->prices()->first();
            $personalTeam->subscriptions()->create([
                'plan_price_id' => $freePrice->id,
                'status' => 'active',
                'starts_at' => now(),
            ]);
        }

        // 7. إنشاء المشاريع التجريبية للفريق الشخصي
        if ($personalTeam) {
            $projectNames = ['متتبع الأخطاء', 'مدير الاختبارات', 'هندسة'];
            foreach ($projectNames as $projectName) {
                Project::firstOrCreate([
                    'team_id' => $personalTeam->id,
                    'name' => $projectName,
                ]);
            }
        }
        $this->call(InvoiceSeeder::class);
    }
}
