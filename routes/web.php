<?php

use App\Http\Controllers\ActingUserController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketCommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketRelationController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:web')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/select-user', [ActingUserController::class, 'select'])->name('acting.select');
Route::post('/select-user/{user}', [ActingUserController::class, 'store'])->name('acting.store');
Route::delete('/acting-user', [ActingUserController::class, 'destroy'])->name('acting.destroy');

Route::middleware(['actor'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');

    Route::get('/projects/{project}/board', [BoardController::class, 'show'])->name('projects.board');
    Route::get('/projects/{project}/backlog', [BacklogController::class, 'index'])->name('projects.backlog');

    Route::get('/projects/{project}/sprints', [SprintController::class, 'index'])->name('projects.sprints.index');
    Route::post('/projects/{project}/sprints', [SprintController::class, 'store'])->name('projects.sprints.store');
    Route::get('/projects/{project}/sprints/{sprint}', [SprintController::class, 'show'])->name('projects.sprints.show');
    Route::patch('/projects/{project}/sprints/{sprint}', [SprintController::class, 'update'])->name('projects.sprints.update');
    Route::post('/projects/{project}/sprints/{sprint}/archive', [SprintController::class, 'archive'])->name('projects.sprints.archive');

    Route::get('/tickets', [TicketController::class, 'indexGlobal'])->name('tickets.all');
    Route::get('/projects/{project}/tickets', [TicketController::class, 'index'])->name('projects.tickets.index');
    Route::get('/projects/{project}/tickets/create', [TicketController::class, 'create'])->name('projects.tickets.create');
    Route::post('/projects/{project}/tickets', [TicketController::class, 'store'])->name('projects.tickets.store');

    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::post('/tickets/{ticket}/archive', [TicketController::class, 'archive'])->name('tickets.archive');
    Route::post('/tickets/{ticket}/restore', [TicketController::class, 'restore'])->name('tickets.restore');
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'changeStatus'])->name('tickets.status');

    Route::post('/tickets/{ticket}/comments', [TicketCommentController::class, 'store'])->name('tickets.comments.store');
    Route::patch('/comments/{comment}', [TicketCommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [TicketCommentController::class, 'destroy'])->name('comments.destroy');

    Route::post('/tickets/{ticket}/relations', [TicketRelationController::class, 'store'])->name('tickets.relations.store');
    Route::delete('/relations/{relation}', [TicketRelationController::class, 'destroy'])->name('tickets.relations.destroy');

    Route::post('/tickets/{ticket}/attachments', [TicketAttachmentController::class, 'store'])->name('tickets.attachments.store');
    Route::get('/attachments/{attachment}', [TicketAttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/attachments/{attachment}', [TicketAttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('/projects/{project}/settings/members', [ProjectMemberController::class, 'index'])->name('projects.members.index');
    Route::post('/projects/{project}/settings/members', [ProjectMemberController::class, 'store'])->name('projects.members.store');
    Route::patch('/projects/{project}/settings/members/{member}', [ProjectMemberController::class, 'update'])->name('projects.members.update');
    Route::delete('/projects/{project}/settings/members/{member}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');

    Route::get('/projects/{project}/settings/api-keys', [ApiKeyController::class, 'index'])->name('projects.api-keys.index');
    Route::post('/projects/{project}/settings/api-keys', [ApiKeyController::class, 'store'])->name('projects.api-keys.store');
    Route::patch('/projects/{project}/settings/api-keys/{apiKey}/rotate', [ApiKeyController::class, 'rotate'])->name('projects.api-keys.rotate');
    Route::post('/projects/{project}/settings/api-keys/{apiKey}/revoke', [ApiKeyController::class, 'revoke'])->name('projects.api-keys.revoke');

    Route::get('/settings/api-keys', [ApiKeyController::class, 'index'])->name('settings.api-keys.index');
    Route::post('/settings/api-keys', [ApiKeyController::class, 'store'])->name('settings.api-keys.store');
    Route::patch('/settings/api-keys/{apiKey}/rotate', [ApiKeyController::class, 'rotate'])->name('settings.api-keys.rotate');
    Route::post('/settings/api-keys/{apiKey}/revoke', [ApiKeyController::class, 'revoke'])->name('settings.api-keys.revoke');
    Route::delete('/settings/api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('settings.api-keys.destroy');

    Route::get('/settings/users', [TeamController::class, 'index'])->name('users.index');
    Route::post('/settings/users', [TeamController::class, 'store'])->name('users.store');
    Route::patch('/settings/users/{user}', [TeamController::class, 'update'])->name('users.update');
    Route::delete('/settings/users/{user}', [TeamController::class, 'destroy'])->name('users.destroy');

    Route::get('/docs/api', fn () => view('docs.api', [
        'content' => File::get(base_path('docs/API.md')),
    ]))->name('docs.api');
});
