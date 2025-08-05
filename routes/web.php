<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin dashboard routes
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('admin.dashboard');

    Route::get('/users', function () {
        return view('admin.users');
    })->name('admin.users');

    Route::get('/conversations', function () {
        return view('admin.conversations');
    })->name('admin.conversations');

    Route::get('/settings', function () {
        return view('admin.settings');
    })->name('admin.settings');
});
