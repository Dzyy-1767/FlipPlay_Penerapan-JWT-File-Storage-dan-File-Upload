<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

// Fallback aman untuk melayani file dari disk 'public' apabila symlink public/storage
// belum tersedia (misalnya pada lingkungan Windows tanpa hak akses symlink).
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim($path, '/');

    if (str_contains($cleanPath, '..') || ! Storage::disk('public')->exists($cleanPath)) {
        abort(404);
    }

    return Storage::disk('public')->response($cleanPath);
})->where('path', '.*');
