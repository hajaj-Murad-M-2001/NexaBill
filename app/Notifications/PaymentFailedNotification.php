<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Subscription $subscription)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $team = Team::find($this->subscription->team_id);
        $graceEndsAt = $team?->graceEndsAt();

        $mail = (new MailMessage)
            ->subject('تعذّر تجديد اشتراكك')
            ->greeting('مرحباً '.$notifiable->name)
            ->line('لم نتمكن من معالجة آخر دفعة لاشتراكك'.($team ? ' في فريق «'.$team->name.'»' : '').'.');

        if ($graceEndsAt) {
            $mail->line('ستحتفظ بإمكانية الوصول حتى '.$graceEndsAt->format('Y-m-d').'، وبعدها سيتم تعليق الخدمة ما لم يتم تحديث وسيلة الدفع.');
        } else {
            $mail->line('يرجى تحديث وسيلة الدفع لتفادي تعليق الخدمة.');
        }

        return $mail
            ->action('تحديث وسيلة الدفع', route('subscriptions.index'))
            ->salutation('فريق '.config('app.name'));
    }

    public function toArray(object $notifiable): array
    {
        $team = Team::find($this->subscription->team_id);
        $graceEndsAt = $team?->graceEndsAt();

        return [
            'type' => 'payment_failed',
            'title' => 'فشل تجديد الاشتراك',
            'team_id' => $this->subscription->team_id,
            'team_name' => $team?->name,
            'subscription_id' => $this->subscription->id,
            'status' => $this->subscription->status,
            'grace_ends_at' => $graceEndsAt?->toIso8601String(),
        ];
    }
}
