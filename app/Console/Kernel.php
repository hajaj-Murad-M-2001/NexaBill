<?php

namespace App\Console;

use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * تحميل جميع ملفات الأوامر الموجودة في مجلد Commands والتوجيهات الخارجيّة.
     *
     * الجدولة (schedule) انتقلت بالكامل لـ routes/console.php - هيك تفادينا
     * تسجيلها مرتين (مرة هون ومرة هناك) اللي كان عم يشغّل الأمر مرتين باليوم.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
