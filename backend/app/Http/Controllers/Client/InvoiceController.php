<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $client = $request->user()->client;

        if (!$client) {
            return response()->json(['data' => []]);
        }

        $invoices = Invoice::where('client_id', $client->id)
            ->whereIn('status', ['sent', 'paid'])
            ->withCount('items')
            ->orderByDesc('issue_date')
            ->paginate(20);

        return response()->json($invoices);
    }

    public function show(Request $request, Invoice $invoice)
    {
        $client = $request->user()->client;
        abort_if(!$client || $invoice->client_id !== $client->id, 403);
        abort_if(!in_array($invoice->status, ['sent', 'paid']), 403);

        $showHours = $client->show_hours;
        $invoice->load(['items' => fn($q) => $showHours ? $q : $q->select('id', 'invoice_id', 'description', 'total')]);

        return response()->json($invoice);
    }
}
