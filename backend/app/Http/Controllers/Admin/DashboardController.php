<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\Invoice;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $weekStart = Carbon::now()->startOfWeek();
        $monthStart = Carbon::now()->startOfMonth();

        // Today's stats
        $todayLogs = TimeLog::whereDate('start_time', $today)
            ->where('user_id', $request->user()->id)
            ->get();

        $todayMinutes = $todayLogs->sum('duration');
        $todayEarnings = $todayLogs->sum(fn($l) => ($l->duration / 60) * $l->hourly_rate);

        // Week stats
        $weekMinutes = TimeLog::whereBetween('start_time', [$weekStart, now()])
            ->where('user_id', $request->user()->id)
            ->sum('duration');

        // Month stats
        $monthEarnings = TimeLog::whereBetween('start_time', [$monthStart, now()])
            ->where('user_id', $request->user()->id)
            ->selectRaw('SUM(duration / 60 * hourly_rate) as earnings')
            ->value('earnings') ?? 0;

        // Tasks overview
        $taskStats = Task::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');

        // Recent tasks
        $recentTasks = Task::with(['project:id,name,color', 'client:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        // Pending invoices
        $pendingInvoices = Invoice::with('client:id,name')
            ->whereIn('status', ['draft', 'sent'])
            ->orderByDesc('issue_date')
            ->limit(5)
            ->get();

        // Budget alerts
        $budgetAlerts = Client::whereRaw('budget_limit > 0')
            ->withSum(['invoices as unpaid_total' => fn($q) => $q->whereIn('status', ['draft', 'sent'])], 'total')
            ->get()
            ->filter(fn($c) => $c->unpaid_total >= $c->budget_limit)
            ->values();

        return response()->json([
            'today_hours'    => round($todayMinutes / 60, 2),
            'today_earnings' => round($todayEarnings, 2),
            'week_hours'     => round($weekMinutes / 60, 2),
            'month_earnings' => round($monthEarnings, 2),
            'task_stats'     => $taskStats,
            'recent_tasks'   => $recentTasks,
            'pending_invoices' => $pendingInvoices,
            'budget_alerts'  => $budgetAlerts,
        ]);
    }

    public function hourlyChart(Request $request)
    {
        $days = $request->days ?? 7;
        $start = Carbon::now()->subDays($days - 1)->startOfDay();

        $data = TimeLog::where('user_id', $request->user()->id)
            ->whereBetween('start_time', [$start, now()])
            ->selectRaw('DATE(start_time) as date, SUM(duration) as total_minutes, SUM(duration/60*hourly_rate) as earnings')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $result = collect();
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->format('Y-m-d');
            $entry = $data->firstWhere('date', $date);
            $result->push([
                'date'     => $date,
                'hours'    => $entry ? round($entry->total_minutes / 60, 2) : 0,
                'earnings' => $entry ? round($entry->earnings, 2) : 0,
            ]);
        }

        return response()->json($result);
    }

    public function clientStats(Request $request)
    {
        $clients = Client::withSum(['invoices as total_paid' => fn($q) => $q->where('status', 'paid')], 'total')
            ->withCount('tasks')
            ->get()
            ->map(fn($c) => [
                'id'          => $c->id,
                'name'        => $c->name,
                'color'       => $c->color,
                'total_paid'  => $c->total_paid ?? 0,
                'tasks_count' => $c->tasks_count,
            ]);

        return response()->json($clients);
    }
}
