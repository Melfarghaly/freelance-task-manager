<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ClientCommentAdded extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(
        public Task    $task,
        public Comment $comment,
        public User    $clientUser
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
        return 'client_comment_added';
    }

    private function payload(): array
    {
        $preview = mb_strimwidth($this->comment->body, 0, 80, '...');

        return [
            'type'        => 'client_comment_added',
            'title'       => 'تعليق جديد من العميل',
            'message'     => "علّق {$this->clientUser->name} على \"{$this->task->title}\": {$preview}",
            'task_id'     => $this->task->id,
            'client_name' => $this->clientUser->name,
        ];
    }
}
