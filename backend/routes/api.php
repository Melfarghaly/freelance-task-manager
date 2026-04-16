<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Client;

// ─── Public Routes ───────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login']);

// ─── Pusher / Broadcasting auth (Bearer token) ────────────────────
Route::middleware('auth:sanctum')->post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
    return \Illuminate\Support\Facades\Broadcast::auth($request);
});

// ─── Authenticated Routes ─────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/fcm-token', [AuthController::class, 'updateFcmToken']);

    // Notifications
    Route::get('/notifications', fn() => response()->json(auth()->user()->notifications()->latest()->limit(30)->get()));
    Route::post('/notifications/{id}/read', fn($id) => tap(auth()->user()->notifications()->findOrFail($id))->markAsRead());
    Route::post('/notifications/read-all', fn() => auth()->user()->unreadNotifications->markAsRead());

    // ─── Admin Routes ─────────────────────────────────────────────
    Route::middleware('admin')->prefix('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard', [Admin\DashboardController::class, 'index']);
        Route::get('/dashboard/hourly-chart', [Admin\DashboardController::class, 'hourlyChart']);
        Route::get('/dashboard/client-stats', [Admin\DashboardController::class, 'clientStats']);

        // Clients
        Route::get('/clients', [Admin\ClientController::class, 'index']);
        Route::post('/clients', [Admin\ClientController::class, 'store']);
        Route::get('/clients/{client}', [Admin\ClientController::class, 'show']);
        Route::put('/clients/{client}', [Admin\ClientController::class, 'update']);
        Route::delete('/clients/{client}', [Admin\ClientController::class, 'destroy']);
        Route::get('/clients/{client}/stats', [Admin\ClientController::class, 'stats']);

        // Projects
        Route::get('/projects', [Admin\ProjectController::class, 'index']);
        Route::post('/projects', [Admin\ProjectController::class, 'store']);
        Route::put('/projects/{project}', [Admin\ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [Admin\ProjectController::class, 'destroy']);

        // Tasks
        Route::get('/tasks', [Admin\TaskController::class, 'index']);
        Route::post('/tasks', [Admin\TaskController::class, 'store']);
        Route::get('/tasks/{task}', [Admin\TaskController::class, 'show']);
        Route::put('/tasks/{task}', [Admin\TaskController::class, 'update']);
        Route::delete('/tasks/{task}', [Admin\TaskController::class, 'destroy']);
        Route::post('/tasks/reorder', [Admin\TaskController::class, 'reorder']);
        Route::post('/tasks/{task}/attachments', [Admin\TaskController::class, 'uploadAttachment']);

        // Time Tracking
        Route::post('/timer/start', [Admin\TimeLogController::class, 'startTimer']);
        Route::post('/timer/stop', [Admin\TimeLogController::class, 'stopTimer']);
        Route::get('/timer/active', [Admin\TimeLogController::class, 'activeTimer']);
        Route::post('/time-logs', [Admin\TimeLogController::class, 'store']);
        Route::put('/time-logs/{timeLog}', [Admin\TimeLogController::class, 'update']);
        Route::delete('/time-logs/{timeLog}', [Admin\TimeLogController::class, 'destroy']);
        Route::get('/tasks/{task}/time-logs', [Admin\TimeLogController::class, 'taskLogs']);

        // Invoices
        Route::get('/invoices', [Admin\InvoiceController::class, 'index']);
        Route::post('/invoices', [Admin\InvoiceController::class, 'store']);
        Route::get('/invoices/uninvoiced-tasks', [Admin\InvoiceController::class, 'uninvoicedTasks']);
        Route::get('/invoices/{invoice}', [Admin\InvoiceController::class, 'show']);
        Route::put('/invoices/{invoice}', [Admin\InvoiceController::class, 'update']);
        Route::delete('/invoices/{invoice}', [Admin\InvoiceController::class, 'destroy']);
        Route::post('/invoices/{invoice}/items', [Admin\InvoiceController::class, 'addItem']);
        Route::put('/invoices/{invoice}/items/{item}', [Admin\InvoiceController::class, 'updateItem']);
        Route::delete('/invoices/{invoice}/items/{item}', [Admin\InvoiceController::class, 'removeItem']);
        Route::post('/invoices/from-task-logs', [Admin\InvoiceController::class, 'fromTaskLogs']);

        // Notes
        Route::get('/notes', [Admin\NoteController::class, 'index']);
        Route::post('/notes', [Admin\NoteController::class, 'store']);
        Route::put('/notes/{note}', [Admin\NoteController::class, 'update']);
        Route::delete('/notes/{note}', [Admin\NoteController::class, 'destroy']);

        // Daily Journal
        Route::get('/daily-journal', [Admin\DailyJournalController::class, 'show']);
        Route::post('/daily-journal', [Admin\DailyJournalController::class, 'updateNotes']);

        // Comments
        Route::post('/tasks/{task}/comments', [Admin\CommentController::class, 'store']);
        Route::put('/comments/{comment}', [Admin\CommentController::class, 'update']);
        Route::delete('/comments/{comment}', [Admin\CommentController::class, 'destroy']);

        // Settings
        Route::get('/settings', [Admin\SettingsController::class, 'show']);
        Route::put('/settings', [Admin\SettingsController::class, 'update']);
        Route::post('/settings/change-password', [Admin\SettingsController::class, 'changePassword']);
    });

    // ─── Client Routes ────────────────────────────────────────────
    Route::middleware('client')->prefix('client')->group(function () {
        Route::get('/tasks', [Client\TaskController::class, 'index']);
        Route::post('/tasks', [Client\TaskController::class, 'store']);
        Route::get('/tasks/{task}', [Client\TaskController::class, 'show']);
        Route::patch('/tasks/{task}/priority', [Client\TaskController::class, 'updatePriority']);
        Route::post('/tasks/{task}/comments', [Client\TaskController::class, 'addComment']);
        Route::post('/tasks/{task}/attachments', [Client\TaskController::class, 'uploadAttachment']);
        Route::get('/invoices', [Client\InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [Client\InvoiceController::class, 'show']);
    });
});
