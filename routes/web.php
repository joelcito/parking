<?php

use App\Http\Controllers\ParkingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['register' => false, 'reset' => false, 'verify' => false, 'confirm' => false]);

Route::middleware('auth')->group(function (): void {
    Route::redirect('/', '/parqueo/recepcion');
    Route::redirect('/home', '/parqueo/recepcion')->name('home');
    Route::get('/parqueo/{module?}', [ParkingController::class, 'index'])->name('parking.index');
});
