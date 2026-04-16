<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class TaskCompleted extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(public Task $task) {}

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
        return 'task_completed';
    }

    private function payload(): array
    {
        return [
            'type'    => 'task_completed',
            'title'   => 'تم إنجاز المهمة ✅',
            'message' => "تم إنجاز مهمتك: {$this->task->title}",
            'task_id' => $this->task->id,
        ];
    }
}
