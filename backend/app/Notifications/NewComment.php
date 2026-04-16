<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewComment extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(public Task $task, public Comment $comment) {}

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
        return 'new_comment';
    }

    private function payload(): array
    {
        $preview = mb_strimwidth($this->comment->body, 0, 80, '...');

        return [
            'type'    => 'new_comment',
            'title'   => 'تعليق جديد من المشرف',
            'message' => "علّق المشرف على \"{$this->task->title}\": {$preview}",
            'task_id' => $this->task->id,
        ];
    }
}
