<?php

use App\Http\Controllers\FormulirController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\PratinjauBeritaAcaraController;
use App\Http\Controllers\KirimWaController;

Route::get('/', [FormulirController::class, 'index'])->name('formulir');
Route::post('/permohonan', [FormulirController::class, 'store'])
    ->middleware('throttle:form-publik')
    ->name('formulir.store');
Route::get('/permohonan/terkirim', [FormulirController::class, 'terkirim'])->name('formulir.terkirim');
Route::get('/lampiran/{lampiran}', LampiranController::class)
    ->middleware('auth')
    ->whereNumber('lampiran')
    ->name('lampiran.unduh');
Route::get('/permohonan/{permohonan}/pratinjau-ba', PratinjauBeritaAcaraController::class)
    ->middleware(['auth', 'throttle:20,1'])
    ->whereNumber('permohonan')
    ->name('berita-acara.pratinjau');
Route::get('/permohonan/{permohonan}/kirim-wa', KirimWaController::class)
    ->middleware(['auth', 'throttle:30,1'])
    ->whereNumber('permohonan')
    ->name('wa.kirim');
