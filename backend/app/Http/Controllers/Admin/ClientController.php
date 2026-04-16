<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::withCount('projects', 'tasks')
            ->withSum('invoices as total_invoiced', 'total')
            ->with('projects:id,client_id,name,status')
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('company', 'like', "%{$request->search}%"))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($clients);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'nullable|email|unique:clients',
            'phone'        => 'nullable|string|max:20',
            'company'      => 'nullable|string|max:255',
            'notes'        => 'nullable|string',
            'budget_limit' => 'nullable|numeric|min:0',
            'color'        => 'nullable|string|max:7',
            'show_hours'   => 'boolean',
            'create_user'  => 'boolean',
            'password'     => 'nullable|string|min:8',
        ]);

        $client = Client::create($data);

        if ($request->create_user && $request->email && $request->password) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($request->password),
                'role'     => 'client',
            ]);
            $client->update(['user_id' => $user->id]);
        }

        return response()->json($client->load('projects'), 201);
    }

    public function show(Client $client)
    {
        $client->load(['projects.tasks', 'invoices' => fn($q) => $q->latest()->limit(5)]);
        $client->loadCount('tasks');
        $client->append('total_unpaid');
        return response()->json($client);
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'name'         => 'sometimes|string|max:255',
            'email'        => 'nullable|email|unique:clients,email,' . $client->id,
            'phone'        => 'nullable|string|max:20',
            'company'      => 'nullable|string|max:255',
            'notes'        => 'nullable|string',
            'budget_limit' => 'nullable|numeric|min:0',
            'color'        => 'nullable|string|max:7',
            'show_hours'   => 'boolean',
        ]);

        $client->update($data);
        return response()->json($client);
    }

    public function destroy(Client $client)
    {
        $client->delete();
        return response()->json(['message' => 'تم حذف العميل بنجاح']);
    }

    public function stats(Client $client)
    {
        $totalHours = $client->tasks()
            ->withSum('timeLogs as total_minutes', 'duration')
            ->get()
            ->sum('total_minutes') / 60;

        $totalEarnings = $client->invoices()->where('status', 'paid')->sum('total');
        $pendingAmount = $client->invoices()->whereIn('status', ['draft', 'sent'])->sum('total');

        return response()->json([
            'total_hours'    => round($totalHours, 2),
            'total_earnings' => $totalEarnings,
            'pending_amount' => $pendingAmount,
            'tasks_done'     => $client->tasks()->where('status', 'done')->count(),
            'tasks_total'    => $client->tasks()->count(),
        ]);
    }
}
