<?php

use App\Http\Controllers\AdminTicketController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

/*
|==========================================================================
| OWASP A01:2025 – Bojāta piekļuves kontrole
|--------------------------------------------------------------------------
| Visa piekļuves kontrole maršrutu līmenī ir redzama šajā failā:
|   - bez middleware ............ pieejams visiem
|   - middleware 'guest' ........ tikai NEpieteikušies (reģistrācija/pieteikšanās)
|   - middleware 'auth' ......... tikai pieteikušies (citādi -> /pieteikties)
|   - middleware 'admin' ........ tikai administrators (citādi -> 403)
|   - middleware 'throttle:...' . pieprasījumu skaita ierobežojums (A06/A07)
|
| Visām POST/PUT/PATCH/DELETE formām Laravel automātiski pārbauda CSRF
| marķieri (Blade direktīva @csrf). Bez derīga marķiera -> kļūda 419.
|==========================================================================
*/

// --- Publiskās lapas -----------------------------------------------------
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/drosiba', [PageController::class, 'security'])->name('security');

// --- Tikai neautentificētiem ---------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/registreties', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registreties', [AuthController::class, 'register'])->middleware('throttle:auth');

    Route::get('/pieteikties', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/pieteikties', [AuthController::class, 'login'])->middleware('throttle:auth');
});

// --- Tikai autentificētiem -----------------------------------------------
Route::middleware('auth')->group(function () {
    Route::post('/iziet', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profils', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profils/lietotajvards', [ProfileController::class, 'updateUsername'])->name('profile.username');
    Route::put('/profils/parole', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profils', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/pieteikumi', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/pieteikumi/jauns', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/pieteikumi', [TicketController::class, 'store'])->name('tickets.store')->middleware('throttle:tickets');
    // whereNumber: {ticket} drīkst būt tikai skaitlis, citādi 404.
    Route::get('/pieteikumi/{ticket}', [TicketController::class, 'show'])->name('tickets.show')->whereNumber('ticket');

    // --- Tikai administratoram ---------------------------------------------
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pieteikumi', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::patch('/pieteikumi/{ticket}/statuss', [AdminTicketController::class, 'updateStatus'])
            ->name('tickets.status')->whereNumber('ticket');
    });
});
