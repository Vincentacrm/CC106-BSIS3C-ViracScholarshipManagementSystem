<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\ScholarshipController::class, 'index'])->name('dashboard');
    Route::get('/workspace/{module}', [\App\Http\Controllers\ScholarshipController::class, 'index'])->name('module');
    Route::post('/workspace/{module}/{id?}', [\App\Http\Controllers\ScholarshipController::class, 'save'])->name('records.save');
    Route::delete('/workspace/{module}/{id}', [\App\Http\Controllers\ScholarshipController::class, 'destroy'])->name('records.delete');
    Route::get('/documents/{id}', [\App\Http\Controllers\ScholarshipController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{id}', [\App\Http\Controllers\ScholarshipController::class, 'deleteDocument'])->name('documents.delete');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
