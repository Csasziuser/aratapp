<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

require __DIR__.'/settings.php';

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', fn() => redirect()->route('home'));
    
    Route::livewire('/home', 'pages::dashboard')->name('home');
});


Route::middleware(['auth','verified','can:manage_fleet' ])->group(function () {
    Route::livewire('/fleet', 'pages::fleet.fleetmanager')->name('fleet.index');
});

Route::middleware(['auth', 'verified', 'can:manage_fields'])->group(function () {
        Route::livewire('/fields', 'pages::fields.fieldmanager')->name('fields.index');
    });

Route::middleware(['auth', 'verified'])->group(function () {
        Route::livewire('/workers', 'pages::hr.workermanager')->name('workers.index');
    });

Route::middleware(['auth', 'verified', 'can:manage_tasks'])
        ->group(function () {
    Route::livewire('/tasks', 'pages::tasks.create')->name('task.create');
});