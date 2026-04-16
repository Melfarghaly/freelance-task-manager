<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Client;
use App\Models\Task;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::with('client:id,name,company,color')
            ->withCount('items')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->client_id, fn($q) => $q->where('client_id', $request->client_id))
            ->when($request->search, fn($q) => $q->where('invoice_number', 'like', "%{$request->search}%"))
            ->orderByDesc('issue_date')
            ->paginate(20);

        return response()->json($invoices);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'  => 'required|exists:clients,id',
            'issue_date' => 'required|date',
            'due_date'   => 'nullable|date|after_or_equal:issue_date',
            'tax_rate'   => 'nullable|numeric|min:0|max:100',
            'notes'      => 'nullable|string',
            'items'      => 'sometimes|array',
            'items.*.description' => 'required|string',
            'items.*.task_id'     => 'nullable|exists:tasks,id',
            'items.*.hours'       => 'required|numeric|min:0',
            'items.*.hourly_rate' => 'required|numeric|min:0',
        ]);

        $invoice = Invoice::create([
            'client_id'      => $data['client_id'],
            'invoice_number' => Invoice::generateNumber(),
            'issue_date'     => $data['issue_date'],
            'due_date'       => $data['due_date'] ?? null,
            'tax_rate'       => $data['tax_rate'] ?? 0,
            'notes'          => $data['notes'] ?? null,
            'status'         => 'draft',
        ]);

        if (!empty($data['items'])) {
            foreach ($data['items'] as $i => $item) {
                $invoice->items()->create([...$item, 'sort_order' => $i]);
            }
        }

        $invoice->recalculate();
        $this->checkBudgetAlert($invoice->client);

        return response()->json($invoice->load(['client', 'items.task']), 201);
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'items.task.project']);
        return response()->json($invoice);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'issue_date' => 'sometimes|date',
            'due_date'   => 'nullable|date',
            'tax_rate'   => 'nullable|numeric|min:0|max:100',
            'notes'      => 'nullable|string',
            'status'     => 'sometimes|in:draft,sent,paid,cancelled',
        ]);

        if (isset($data['status'])) {
            if ($data['status'] === 'sent' && $invoice->status === 'draft') {
                $data['sent_at'] = now();
            }
            if ($data['status'] === 'paid' && $invoice->status !== 'paid') {
                $data['paid_at'] = now();
            }
        }

        $invoice->update($data);

        if (isset($data['tax_rate'])) {
            $invoice->recalculate();
        }

        return response()->json($invoice->load(['client', 'items']));
    }

    public function updateItem(Request $request, Invoice $invoice, $itemId)
    {
        $item = $invoice->items()->findOrFail($itemId);

        $data = $request->validate([
            'description' => 'sometimes|string',
            'hours'       => 'sometimes|numeric|min:0',
            'hourly_rate' => 'sometimes|numeric|min:0',
        ]);

        $item->update($data);
        $invoice->recalculate();

        return response()->json($invoice->load('items'));
    }

    public function addItem(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'description' => 'required|string',
            'task_id'     => 'nullable|exists:tasks,id',
            'hours'       => 'required|numeric|min:0',
            'hourly_rate' => 'required|numeric|min:0',
        ]);

        $invoice->items()->create([...$data, 'sort_order' => $invoice->items()->count()]);
        $invoice->recalculate();

        return response()->json($invoice->load('items'));
    }

    public function removeItem(Invoice $invoice, $itemId)
    {
        $invoice->items()->findOrFail($itemId)->delete();
        $invoice->recalculate();
        return response()->json($invoice->load('items'));
    }

    /**
     * Return tasks for a client that have never been linked to any invoice item.
     * Includes total logged hours and the default hourly rate from time logs.
     */
    public function uninvoicedTasks(Request $request)
    {
        $request->validate(['client_id' => 'required|exists:clients,id']);

        // IDs of tasks that are already on at least one invoice item
        $invoicedTaskIds = InvoiceItem::whereNotNull('task_id')->pluck('task_id')->unique();

        $tasks = Task::where('client_id', $request->client_id)
            ->whereNotIn('id', $invoicedTaskIds)
            ->where('status', '!=', 'done') // optionally keep only active; remove this line to show all
            ->with('project:id,name,color')
            ->withSum('timeLogs as total_minutes', 'duration')
            ->withAvg('timeLogs as avg_hourly_rate', 'hourly_rate')
            ->orderBy('status')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($task) {
                $task->total_hours   = round(($task->total_minutes ?? 0) / 60, 2);
                $task->hourly_rate   = round($task->avg_hourly_rate ?? 0, 2);
                return $task;
            });

        return response()->json($tasks);
    }

    public function fromTaskLogs(Request $request)
    {
        $request->validate([
            'client_id'  => 'required|exists:clients,id',
            'task_ids'   => 'required|array',
            'task_ids.*' => 'exists:tasks,id',
        ]);

        $tasks = Task::whereIn('id', $request->task_ids)
            ->with('timeLogs')
            ->get();

        $items = $tasks->map(fn($task) => [
            'task_id'     => $task->id,
            'description' => $task->title,
            'hours'       => round($task->timeLogs->sum('duration') / 60, 2),
            'hourly_rate' => $task->timeLogs->first()?->hourly_rate ?? auth()->user()->hourly_rate,
        ])->filter(fn($item) => $item['hours'] > 0)->values();

        return response()->json(['items' => $items]);
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return response()->json(['message' => 'تم حذف الفاتورة بنجاح']);
    }

    private function checkBudgetAlert(Client $client): void
    {
        if ($client->isBudgetExceeded()) {
            // Notify admin
            $admins = \App\Models\User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\BudgetAlert($client));
            }
        }
    }
}
