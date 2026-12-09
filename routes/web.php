<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebugController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\LampController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:3,1');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices');
    Route::post('/devices/command', [DeviceController::class, 'command'])->middleware('throttle:30,1')->name('devices.command');
    Route::post('/devices/lamps', [LampController::class, 'store'])->middleware('throttle:20,1')->name('devices.lamps.store');
    Route::post('/devices/lamps/all', [LampController::class, 'toggleAll'])->middleware('throttle:30,1')->name('devices.lamps.all');
    Route::post('/devices/lamps/{lamp}/toggle', [LampController::class, 'toggle'])->middleware('throttle:60,1')->name('devices.lamps.toggle');
    Route::delete('/devices/lamps/{lamp}', [LampController::class, 'destroy'])->middleware('throttle:20,1')->name('devices.lamps.destroy');
    Route::get('/automation', [AutomationController::class, 'index'])->name('automation');
    Route::patch('/automation/{rule}', [AutomationController::class, 'update'])->name('automation.update');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
    Route::post('/activity/{command}/retry', [ActivityController::class, 'retry'])->middleware('throttle:20,1')->name('activity.retry');
    Route::get('/debug', [DebugController::class, 'index'])->name('debug');
    Route::post('/debug/recover', [DebugController::class, 'recover'])->middleware('throttle:20,1')->name('debug.recover');
    Route::post('/debug/simulate', [DebugController::class, 'simulate'])->middleware('throttle:20,1')->name('debug.simulate');
    Route::get('/debug/export', [DebugController::class, 'export'])->name('debug.export');
    Route::patch('/debug/logs/{log}/resolve', [DebugController::class, 'resolve'])->name('debug.logs.resolve');
    Route::delete('/debug/logs/resolved', [DebugController::class, 'clearResolved'])->name('debug.logs.clear-resolved');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
