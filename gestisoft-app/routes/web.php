<?php

use App\Http\Controllers\CajaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('role:admin')->group(function () {
        Route::resource('inventory', ProductController::class)
            ->parameters(['inventory' => 'product'])
            ->except(['show']);
        Route::resource('users', \App\Http\Controllers\UserController::class)
            ->only(['index', 'create', 'store', 'destroy']);
        Route::get('/cajas', [CajaController::class, 'index'])->name('cajas.index');
        Route::get('/cajas/{id}/transacciones', [CajaController::class, 'transacciones'])->name('cajas.transacciones');
    });

    Route::get('/pos', [POSController::class, 'index'])->name('pos.index');
    Route::get('/pos/search', [POSController::class, 'search'])->name('pos.search');
    Route::post('/pos/checkout', [POSController::class, 'checkout'])->name('pos.checkout');
    Route::get('/pos/boleta/{id}', [POSController::class, 'boleta'])->name('pos.boleta');

    // Módulo Caja (PBI-03: Arqueo, Retiros con Autorización Admin y Cierre de Turno)
    Route::get('/caja/estado', [CajaController::class, 'estado'])->name('caja.estado');
    Route::post('/caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
    Route::post('/caja/retirar', [CajaController::class, 'retirar'])->name('caja.retirar');
    Route::post('/caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
    Route::get('/caja/resumen/{id}', [CajaController::class, 'resumen'])->name('caja.resumen');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
