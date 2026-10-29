<?php

namespace App\Notifications;

use App\Models\Feature;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeatureUsageWarning extends Notification
{
    use Queueable;

    public function __construct(
        public Feature $feature,
        public int $currentUsage,
        public int $limit,
        public float $percentage
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("تحذير: أقتربت من استهلاك حد ميزة {$this->feature->name}")
            ->greeting("أهلاً {$notifiable->name}!")
            ->line("لقد استهلك فريقك أكثر من {$this->percentage}% من الحد المسموح لميزة ({$this->feature->name}).")
            ->line("الاستهلاك الحالي: {$this->currentUsage} من أصل {$this->limit}.")
            ->action('ترقية الخطة الان', url('/subscription/upgrade'))
            ->line('ترقية الخطة تضمن استمرارية خدماتك دون انقطاع.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'feature_id' => $this->feature->id,
            'feature_name' => $this->feature->name,
            'current_usage' => $this->currentUsage,
            'limit' => $this->limit,
            'percentage' => $this->percentage,
        ];
    }
}