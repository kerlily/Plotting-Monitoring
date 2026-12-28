<?php

use App\Http\Controllers\FormulirController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\PratinjauBeritaAcaraController;
use App\Http\Controllers\LacakController;
use App\Http\Controllers\CetakSuratTugasController;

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
Route::get('/lacak', [LacakController::class, 'form'])->name('lacak');
Route::post('/lacak', [LacakController::class, 'cari'])
    ->middleware('throttle:lacak-publik')
    ->name('lacak.cari');
Route::get('/surat-tugas/{suratTugas}/cetak', CetakSuratTugasController::class)
    ->middleware(['auth', 'throttle:20,1'])
    ->whereNumber('suratTugas')
    ->name('surat-tugas.cetak');
Route::get('/surat-tugas/catatan/{catatan}/file', \App\Http\Controllers\FileCatatanTugasController::class)
    ->middleware('auth')
    ->whereNumber('catatan')
    ->name('surat-tugas.file');
