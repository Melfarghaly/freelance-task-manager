<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $notes = Note::where('user_id', $request->user()->id)
            ->with('tasks:id,title,status')
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%")
                ->orWhere('content', 'like', "%{$request->search}%"))
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json($notes);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => 'nullable|string|max:255',
            'content'  => 'required|string',
            'color'    => 'nullable|string|max:7',
            'is_pinned' => 'boolean',
            'task_ids' => 'nullable|array',
            'task_ids.*' => 'exists:tasks,id',
        ]);

        $note = Note::create([...$data, 'user_id' => $request->user()->id]);

        if (!empty($data['task_ids'])) {
            $note->tasks()->sync($data['task_ids']);
        }

        return response()->json($note->load('tasks:id,title'), 201);
    }

    public function update(Request $request, Note $note)
    {
        $this->authorize('update', $note);

        $data = $request->validate([
            'title'     => 'nullable|string|max:255',
            'content'   => 'sometimes|string',
            'color'     => 'nullable|string|max:7',
            'is_pinned' => 'boolean',
            'task_ids'  => 'nullable|array',
            'task_ids.*' => 'exists:tasks,id',
        ]);

        $note->update($data);

        if (array_key_exists('task_ids', $data)) {
            $note->tasks()->sync($data['task_ids'] ?? []);
        }

        return response()->json($note->load('tasks:id,title'));
    }

    public function destroy(Note $note)
    {
        $this->authorize('delete', $note);
        $note->delete();
        return response()->json(['message' => 'تم حذف الملاحظة بنجاح']);
    }
}
