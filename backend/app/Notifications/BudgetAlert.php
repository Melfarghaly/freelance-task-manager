<?php

namespace App\Notifications;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BudgetAlert extends Notification
{
    use Queueable;

    public function __construct(public Client $client) {}

    public function via($notifiable): array { return ['database']; }

    public function toDatabase($notifiable): array
    {
        return [
            'type'    => 'budget_alert',
            'title'   => 'تنبيه: تجاوز الميزانية',
            'message' => "العميل {$this->client->name} تجاوز حد الميزانية المحدد",
            'client_id' => $this->client->id,
        ];
    }
}
