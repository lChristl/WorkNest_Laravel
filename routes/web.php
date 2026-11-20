<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupMemberController;
use App\Http\Controllers\GroupTaskController;
use App\Http\Controllers\MicrosoftController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

// Pages only for people who are NOT logged in
    Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/auth/microsoft/redirect', [MicrosoftController::class, 'redirect'])->name('microsoft.redirect');
    Route::get('/auth/microsoft/callback', [MicrosoftController::class, 'callback'])->name('microsoft.callback');
});

// Pages only for people who ARE logged in
Route::middleware('auth')->group(function () {
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');

    Route::get('/tasks/date/{date}', [TaskController::class, 'byDate'])
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')
        ->name('tasks.by-date');

    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');

    // Groups
    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::delete('/groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');

    // Group members
    Route::post('/groups/{group}/members', [GroupMemberController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('groups.members.store');
    Route::delete('/groups/{group}/members/{user}', [GroupMemberController::class, 'destroy'])->name('groups.members.destroy');
    Route::delete('/groups/{group}/leave', [GroupMemberController::class, 'leave'])->name('groups.leave');

    // Group tasks
    Route::post('/groups/{group}/tasks', [GroupTaskController::class, 'store'])->name('groups.tasks.store');
    Route::put('/groups/{group}/tasks/{task}', [GroupTaskController::class, 'update'])->name('groups.tasks.update');
    Route::delete('/groups/{group}/tasks/{task}', [GroupTaskController::class, 'destroy'])->name('groups.tasks.destroy');
    Route::patch('/groups/{group}/tasks/{task}/submit', [GroupTaskController::class, 'submit'])->name('groups.tasks.submit');
    Route::patch('/groups/{group}/tasks/{task}/review', [GroupTaskController::class, 'review'])->name('groups.tasks.review');
    Route::patch('/groups/{group}/tasks/{task}/progress', [GroupTaskController::class, 'progress'])->name('groups.tasks.progress');
    Route::patch('/groups/{group}/tasks/{task}/updates/{update}/approve', [GroupTaskController::class, 'approve'])->name('groups.tasks.approve');
    Route::patch('/groups/{group}/tasks/{task}/updates/{update}/reject', [GroupTaskController::class, 'reject'])->name('groups.tasks.reject');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});