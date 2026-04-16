<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Task;
use App\Notifications\NewComment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Task $task)
    {
        $data = $request->validate([
            'body'      => 'required|string',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        $comment = $task->comments()->create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        $comment->load('user:id,name,avatar,role');

        // Notify client (never let a Pusher/broadcast failure break the API response)
        try {
            if ($task->client && $task->client->user && $task->client->user->id !== $request->user()->id) {
                $task->client->user->notify(new NewComment($task, $comment));
            }
        } catch (\Throwable $e) {
            \Log::warning('NewComment notification failed: ' . $e->getMessage());
        }

        return response()->json($comment, 201);
    }

    public function update(Request $request, Comment $comment)
    {
        $comment->update($request->validate(['body' => 'required|string']));
        return response()->json($comment);
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();
        return response()->json(['message' => 'تم حذف التعليق']);
    }
}
