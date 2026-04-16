<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyLog;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DailyJournalController extends Controller
{
    public function show(Request $request)
    {
        $date = $request->date ?? today()->format('Y-m-d');

        $log = DailyLog::firstOrCreate(
            ['user_id' => $request->user()->id, 'date' => $date],
            ['notes' => '']
        );

        // Tasks for this day
        $tasks = Task::whereDate('due_date', $date)
            ->orWhere(fn($q) => $q->whereDate('created_at', $date)->where('status', '!=', 'done'))
            ->with(['project:id,name,color', 'client:id,name'])
            ->withSum('timeLogs as total_minutes', 'duration')
            ->orderBy('priority', 'desc')
            ->get();

        // Time logs for this day
        $timeLogs = \App\Models\TimeLog::whereDate('start_time', $date)
            ->where('user_id', $request->user()->id)
            ->with('task:id,title')
            ->get();

        $totalMinutes = $timeLogs->sum('duration');
        $totalEarnings = $timeLogs->sum(fn($l) => ($l->duration / 60) * $l->hourly_rate);

        return response()->json([
            'log'            => $log,
            'tasks'          => $tasks,
            'total_hours'    => round($totalMinutes / 60, 2),
            'total_earnings' => round($totalEarnings, 2),
        ]);
    }

    public function updateNotes(Request $request)
    {
        $data = $request->validate([
            'date'  => 'required|date',
            'notes' => 'required|string',
        ]);

        $log = DailyLog::updateOrCreate(
            ['user_id' => $request->user()->id, 'date' => $data['date']],
            ['notes' => $data['notes']]
        );

        return response()->json($log);
    }
}
