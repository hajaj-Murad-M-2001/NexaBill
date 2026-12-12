<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $projectsFeature = Feature::updateOrCreate(
            ['code' => 'projects_limit'],
            ['name' => 'عدد المشاريع', 'is_metered' => false]
        );

        $apiCallsFeature = Feature::updateOrCreate(
            ['code' => 'api_calls'],
            ['name' => 'استدعاءات الـ API', 'is_metered' => true]
        );

        $plans = [
            [
                'slug' => 'free',
                'name' => 'مجانية',
                'description' => 'الخطة الأساسية للاستخدام الفردي والتجربة.',
                'sort_order' => 1,
                'is_featured' => false,
                'prices' => [
                    ['interval' => 'monthly', 'price' => 0, 'trial' => 0],
                ],
                'features' => [
                    'projects' => 3,
                    'api' => 1000,
                ],
            ],
            [
                'slug' => 'pro',
                'name' => 'احترافية',
                'description' => 'مناسبة للمطورين والمشاريع الفردية المتقدمة.',
                'sort_order' => 2,
                'is_featured' => true,
                'prices' => [
                    ['interval' => 'monthly', 'price' => 10, 'trial' => 14],
                    ['interval' => 'yearly', 'price' => 100, 'trial' => 14],
                ],
                'features' => [
                    'projects' => 15,
                    'api' => 25000,
                ],
            ],
            [
                'slug' => 'teams',
                'name' => 'الفرق',
                'description' => 'مخصصة لفرق العمل المشتركة مع صلاحيات واستخدام أعلى.',
                'sort_order' => 3,
                'is_featured' => false,
                'prices' => [
                    ['interval' => 'monthly', 'price' => 29, 'trial' => 14],
                    ['interval' => 'yearly', 'price' => 290, 'trial' => 14],
                ],
                'features' => [
                    'projects' => null,
                    'api' => 100000,
                ],
            ],
        ];

        foreach ($plans as $data) {
            $plan = Plan::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'sort_order' => $data['sort_order'],
                    'is_featured' => $data['is_featured'],
                    'is_active' => true,
                ]
            );

            foreach ($data['prices'] as $price) {
                $plan->prices()->updateOrCreate(
                    [
                        'currency' => 'USD',
                        'billing_interval' => $price['interval'],
                    ],
                    [
                        'price' => $price['price'],
                        'trial_period_days' => $price['trial'],
                        'is_active' => true,
                    ]
                );
            }

            $plan->planFeatures()->updateOrCreate(
                ['feature_id' => $projectsFeature->id],
                ['limit_value' => $data['features']['projects']]
            );

            $plan->planFeatures()->updateOrCreate(
                ['feature_id' => $apiCallsFeature->id],
                ['limit_value' => $data['features']['api']]
            );
        }
    }
}
