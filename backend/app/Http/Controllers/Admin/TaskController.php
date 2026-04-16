<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Attachment;
use App\Notifications\TaskCompleted;
use App\Notifications\AdminTaskStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::with(['project:id,name,color', 'client:id,name,color', 'assignedTo:id,name,avatar'])
            ->withSum('timeLogs as total_minutes', 'duration')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->client_id, fn($q) => $q->where('client_id', $request->client_id))
            ->when($request->project_id, fn($q) => $q->where('project_id', $request->project_id))
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->when($request->date, fn($q) => $q->whereDate('due_date', $request->date))
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 30);

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id'       => 'required|exists:projects,id',
            'client_id'        => 'required|exists:clients,id',
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'status'           => 'in:todo,in_progress,done',
            'priority'         => 'in:low,medium,high',
            'due_date'         => 'nullable|date',
            'estimated_hours'  => 'nullable|numeric|min:0',
            'assigned_to'      => 'nullable|exists:users,id',
        ]);

        $task = Task::create($data);
        return response()->json($task->load(['project', 'client']), 201);
    }

    public function show(Task $task)
    {
        $task->load([
            'project', 'client', 'assignedTo',
            'timeLogs.user:id,name,avatar',
            'attachments',
            'comments' => fn($q) => $q->whereNull('parent_id')->with(['user:id,name,avatar', 'replies.user:id,name,avatar']),
            'notes:id,title,color',
        ]);
        return response()->json($task);
    }

    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title'           => 'sometimes|string|max:255',
            'description'     => 'nullable|string',
            'status'          => 'sometimes|in:todo,in_progress,done',
            'priority'        => 'sometimes|in:low,medium,high',
            'due_date'        => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
            'assigned_to'     => 'nullable|exists:users,id',
            'sort_order'      => 'nullable|integer',
        ]);

        $oldStatus  = $task->status;
        $wasNotDone = $oldStatus !== 'done';
        $task->update($data);

        if (isset($data['status']) && $data['status'] !== $oldStatus) {
            $clientUser = $task->client?->user;

            try {
                if ($data['status'] === 'done' && $wasNotDone) {
                    $task->update(['completed_at' => now()]);
                    if ($clientUser) {
                        $clientUser->notify(new TaskCompleted($task));
                    }
                } elseif ($clientUser) {
                    $clientUser->notify(new AdminTaskStatusChanged($task, $oldStatus, $data['status']));
                }
            } catch (\Throwable $e) {
                \Log::warning('Task status notification failed: ' . $e->getMessage());
            }
        }

        return response()->json($task->load(['project', 'client']));
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return response()->json(['message' => 'تم حذف المهمة بنجاح']);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'tasks' => 'required|array',
            'tasks.*.id' => 'required|exists:tasks,id',
            'tasks.*.sort_order' => 'required|integer',
        ]);

        foreach ($request->tasks as $item) {
            Task::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return response()->json(['message' => 'تم إعادة ترتيب المهام بنجاح']);
    }

    public function uploadAttachment(Request $request, Task $task)
    {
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
}
