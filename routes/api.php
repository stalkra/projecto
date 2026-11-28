<?php

use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.key', 'throttle:api-key'])->group(function (): void {
    Route::get('/', fn () => response()->json([
        'data' => [
            'name' => config('app.name'),
            'version' => 'v1',
            'documentation' => 'docs/API.md',
            'authentication' => 'Bearer API key',
        ],
    ]));

    Route::middleware('api.scope:projects:read')->group(function (): void {
        Route::get('/projects', [ProjectController::class, 'index']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::get('/projects/{project}/members', [ProjectController::class, 'members']);
        Route::get('/projects/{project}/sprints', [ProjectController::class, 'sprints']);
        Route::get('/projects/{project}/sprints/{sprint}', [ProjectController::class, 'sprint']);
        Route::get('/projects/{project}/sprints/{sprint}/tickets', [ProjectController::class, 'sprintTickets']);
        Route::get('/projects/{project}/tickets', [ProjectController::class, 'tickets']);
    });

    Route::middleware('api.scope:tickets:read')->group(function (): void {
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
        Route::get('/tickets/{ticket}/attachments', [TicketController::class, 'attachments']);
        Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'attachment']);
        Route::get('/tickets/{ticket}/attachments/{attachment}/download', [TicketController::class, 'downloadAttachment'])
            ->name('api.v1.attachments.download');
    });

    Route::middleware('api.scope:comments:read')->group(function (): void {
        Route::get('/tickets/{ticket}/comments', [TicketController::class, 'comments']);
    });

    Route::middleware('api.scope:activity:read')->group(function (): void {
        Route::get('/tickets/{ticket}/activity', [TicketController::class, 'activity']);
    });

    Route::middleware('api.scope:tickets:write')->group(function (): void {
        Route::post('/tickets', [TicketController::class, 'store']);
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update']);
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'changeStatus']);
        Route::patch('/tickets/{ticket}/assignee', [TicketController::class, 'assign']);
        Route::post('/tickets/{ticket}/sub-tickets', [TicketController::class, 'storeSubTicket']);
        Route::post('/tickets/{ticket}/relations', [TicketController::class, 'storeRelation']);
        Route::delete('/tickets/{ticket}/relations/{relation}', [TicketController::class, 'destroyRelation']);
        Route::post('/tickets/{ticket}/attachments', [TicketController::class, 'storeAttachment']);
    });

    Route::middleware('api.scope:comments:write')->group(function (): void {
        Route::post('/tickets/{ticket}/comments', [TicketController::class, 'storeComment']);
        Route::patch('/comments/{comment}', [TicketController::class, 'updateComment']);
        Route::delete('/comments/{comment}', [TicketController::class, 'destroyComment']);
    });
});
