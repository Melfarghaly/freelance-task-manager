<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AdminTaskStatusChanged extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    private static array $labels = [
        'todo'        => 'للتنفيذ',
        'in_progress' => 'جاري التنفيذ',
        'done'        => 'منجزة ✅',
    ];

    public function __construct(
        public Task   $task,
        public string $oldStatus,
        public string $newStatus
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
        return 'admin_status_changed';
    }

    private function payload(): array
    {
        $newLabel = self::$labels[$this->newStatus] ?? $this->newStatus;

        return [
            'type'       => 'admin_status_changed',
            'title'      => 'تحديث حالة المهمة',
            'message'    => "تم تغيير حالة مهمتك \"{$this->task->title}\" إلى: {$newLabel}",
            'task_id'    => $this->task->id,
            'new_status' => $this->newStatus,
        ];
    }
}
