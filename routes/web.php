<?php

use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function () {
    return redirect('/admin');
});

// Include admin routes
require __DIR__ . '/admin.php';
