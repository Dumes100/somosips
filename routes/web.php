<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use App\Http\Controllers\AfiliadoController;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
    
    // Ruta para importar afiliados (SIN /api/)
    Route::post('afiliados/importar', [AfiliadoController::class, 'importar'])
        ->name('afiliados.importar');
});

require __DIR__.'/settings.php';