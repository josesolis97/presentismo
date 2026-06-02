<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmpleadoController;
use App\Http\Controllers\Api\FichadaController;
use App\Http\Controllers\Api\QrController;
use App\Http\Controllers\Api\TurnoController;
use App\Http\Middleware\EnsureEmpleadoIsActive;
use Illuminate\Support\Facades\Route;

// Auth — sin token requerido
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/logout', [AuthController::class, 'logout'])
    ->middleware('auth:empleado');

// Protegidas — requieren token de empleado activo
Route::middleware(['auth:empleado', EnsureEmpleadoIsActive::class])->group(function () {
    Route::get('me', [EmpleadoController::class, 'show']);
    Route::get('turno/hoy', [TurnoController::class, 'hoy']);
    Route::get('fichadas', [FichadaController::class, 'index']);
    Route::post('fichadas', [FichadaController::class, 'store']);
});

// QR — solo para operadores del panel (guard web)
Route::middleware('auth:web')->group(function () {
    Route::get('qr/{objetivo}', [QrController::class, 'show']);
});
