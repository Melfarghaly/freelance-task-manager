<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Notifications\TaskCreatedByClient;
use App\Notifications\ClientCommentAdded;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $client = $request->user()->client;

        if (!$client) {
            return response()->json(['data' => []]);
        }

        $tasks = Task::where('client_id', $client->id)
            ->with(['project:id,name,color'])
            ->when($client->show_hours, fn($q) => $q->withSum('timeLogs as total_minutes', 'duration'))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('priority', 'desc')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($tasks);
    }

    public function show(Request $request, Task $task)
    {
        $client = $request->user()->client;

        abort_if(!$client || $task->client_id !== $client->id, 403);

        $task->load([
            'project:id,name,color',
            'attachments',
            'comments' => fn($q) => $q->whereNull('parent_id')
                ->with(['user:id,name,avatar', 'replies.user:id,name,avatar']),
        ]);

        if (!$client->show_hours) {
            $task->makeHidden(['total_minutes', 'total_hours']);
        }

        return response()->json($task);
    }

    public function store(Request $request)
    {
        $client = $request->user()->client;

        abort_if(!$client, 403, 'لا يوجد حساب عميل مرتبط.');

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'project_id'  => 'nullable|exists:projects,id',
        ]);

        if (!empty($data['project_id'])) {
            $project = Project::where('id', $data['project_id'])
                ->where('client_id', $client->id)
                ->first();
            abort_if(!$project, 403, 'هذا المشروع لا ينتمي إليك.');
        } else {
            $data['project_id'] = $client->projects()->value('id');
        }

        $task = Task::create([
            'client_id'   => $client->id,
            'project_id'  => $data['project_id'],
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => 'todo',
            'priority'    => 'medium',
        ]);

        $task->load('project:id,name,color');

        // ── Notify all admins (never fail the request if Pusher is down) ──
        try {
            $admins = User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new TaskCreatedByClient($task, $request->user()));
            }
        } catch (\Throwable $e) {
            \Log::warning('TaskCreatedByClient notification failed: ' . $e->getMessage());
        }

        return response()->json($task, 201);
    }

    public function uploadAttachment(Request $request, Task $task)
    {
        $client = $request->user()->client;
        abort_if(!$client || $task->client_id !== $client->id, 403);

        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $mime = $file->getMimeType();
        $type = str_starts_with($mime, 'image/') ? 'image'
            : (str_starts_with($mime, 'audio/') ? 'audio'
            : (str_starts_with($mime, 'video/') ? 'video' : 'document'));

        $path = $file->store('attachments/' . $task->id, 'public');

        $attachment = $task->attachments()->create([
            'user_id'       => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'filename'      => basename($path),
            'path'          => $path,
            'type'          => $type,
            'size'          => $file->getSize(),
            'mime_type'     => $mime,
        ]);

        return response()->json($attachment, 201);
    }

    public function updatePriority(Request $request, Task $task)
    {
        $client = $request->user()->client;
        abort_if(!$client || $task->client_id !== $client->id, 403);

        $request->validate(['priority' => 'required|in:low,medium,high']);
        $task->update(['priority' => $request->priority]);

        return response()->json($task);
    }

    public function addComment(Request $request, Task $task)
    {
        $client = $request->user()->client;
        abort_if(!$client || $task->client_id !== $client->id, 403);

        $comment = $task->comments()->create([
            'body'    => $request->validate(['body' => 'required|string'])['body'],
            'user_id' => $request->user()->id,
        ]);

        $comment->load('user:id,name,avatar,role');

        // ── Notify all admins (never fail the request if Pusher is down) ──
        try {
            $admins = User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new ClientCommentAdded($task, $comment, $request->user()));
            }
        } catch (\Throwable $e) {
            \Log::warning('ClientCommentAdded notification failed: ' . $e->getMessage());
        }

        return response()->json($comment, 201);
    }
}
