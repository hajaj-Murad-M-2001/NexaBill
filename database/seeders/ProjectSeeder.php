<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Seeder; // أو المستخدم حسب هيكل قاعدة البيانات لديك

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // جلب أول فريق أو مستخدم متاح لربط المشاريع به
        $team = Team::first();

        if (! $team) {
            return;
        }

        $projects = [
            'متتبع الأخطاء',
            'مدير الاختبارات',
            'هندسة',
        ];

        foreach ($projects as $projectName) {
            Project::firstOrCreate([
                'name' => $projectName,
                'team_id' => $team->id, // تأكد من حقل الربط لديك سواء كان team_id أو user_id
            ]);
        }
    }
}
