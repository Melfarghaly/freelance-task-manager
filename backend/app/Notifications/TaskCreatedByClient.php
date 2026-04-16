<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class TaskCreatedByClient extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(
        public Task $task,
        public User $clientUser
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toDatabase($notifiable): array
    {
        return $this->payload();
    }

    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->payload());
    }

    public function broadcastType(): string
    {
        return 'task_created_by_client';
    }

    private function payload(): array
    {
        return [
            'type'        => 'task_created_by_client',
            'title'       => 'مهمة جديدة من العميل',
            'message'     => "أضاف {$this->clientUser->name} مهمة جديدة: {$this->task->title}",
            'task_id'     => $this->task->id,
            'client_name' => $this->clientUser->name,
        ];
    }
}
