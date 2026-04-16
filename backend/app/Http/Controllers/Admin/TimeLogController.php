<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimeLog;
use App\Models\Task;
use Illuminate\Http\Request;

class TimeLogController extends Controller
{
    public function startTimer(Request $request)
    {
        $request->validate(['task_id' => 'required|exists:tasks,id']);

        // Stop any running timer
        TimeLog::where('user_id', $request->user()->id)
            ->whereNull('end_time')
            ->each(function ($log) {
                $log->update([
                    'end_time' => now(),
                    'duration' => (int) now()->diffInMinutes($log->start_time),
                ]);
            });

        $log = TimeLog::create([
            'task_id'     => $request->task_id,
            'user_id'     => $request->user()->id,
            'start_time'  => now(),
            'hourly_rate' => $request->user()->hourly_rate,
            'is_manual'   => false,
        ]);

        return response()->json($log->load('task:id,title'), 201);
    }

    public function stopTimer(Request $request)
    {
        $log = TimeLog::where('user_id', $request->user()->id)
            ->whereNull('end_time')
            ->latest()
            ->firstOrFail();

        $duration = (int) now()->diffInMinutes($log->start_time);
        $log->update([
            'end_time' => now(),
            'duration' => max(1, $duration),
        ]);

        return response()->json($log->load('task:id,title'));
    }

    public function activeTimer(Request $request)
    {
        $log = TimeLog::where('user_id', $request->user()->id)
            ->whereNull('end_time')
            ->with('task:id,title,project_id,client_id')
            ->latest()
            ->first();

        return response()->json(['timer' => $log]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'task_id'     => 'required|exists:tasks,id',
            'start_time'  => 'required|date',
            'end_time'    => 'required|date|after:start_time',
            'notes'       => 'nullable|string',
            'hourly_rate' => 'nullable|numeric|min:0',
        ]);

        $duration = (int) \Carbon\Carbon::parse($data['start_time'])
            ->diffInMinutes($data['end_time']);

        $log = TimeLog::create([
            ...$data,
            'user_id'     => $request->user()->id,
            'duration'    => $duration,
            'hourly_rate' => $data['hourly_rate'] ?? $request->user()->hourly_rate,
            'is_manual'   => true,
        ]);

        return response()->json($log->load('task:id,title'), 201);
    }

    public function update(Request $request, TimeLog $timeLog)
    {
        $data = $request->validate([
            'duration'    => 'sometimes|integer|min:1',
            'notes'       => 'nullable|string',
            'hourly_rate' => 'nullable|numeric|min:0',
        ]);
        $timeLog->update($data);
        return response()->json($timeLog);
    }

    public function destroy(TimeLog $timeLog)
    {
        $timeLog->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }

    public function taskLogs(Task $task)
    {
        $logs = $task->timeLogs()->with('user:id,name,avatar')->latest()->get();
        return response()->json($logs);
    }
}
