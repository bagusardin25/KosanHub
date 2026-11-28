<?php

use App\Http\Controllers\Web\BerandaController;
use App\Http\Controllers\Web\KamarController;
use App\Http\Controllers\Web\KontrakController;
use App\Http\Controllers\Web\PenyewaController;
use App\Http\Controllers\Web\PropertiController;
use App\Http\Controllers\Web\ProsesTagihanController;
use App\Http\Controllers\Web\TagihanController;
use App\Http\Controllers\Web\TunggakanController;
use Illuminate\Support\Facades\Route;

// Antarmuka web untuk pengelola kos. Aturan bisnis memakai service yang sama dengan API (/api/...).

Route::get('/', BerandaController::class)->name('beranda');

// Properti & kamar
Route::get('kamar', [KamarController::class, 'index'])->name('kamar.index');
Route::get('kamar/baru', [KamarController::class, 'create'])->name('kamar.create');
Route::post('kamar', [KamarController::class, 'store'])->name('kamar.store');
Route::get('kamar/{room}/ubah', [KamarController::class, 'edit'])->name('kamar.edit');
Route::put('kamar/{room}', [KamarController::class, 'update'])->name('kamar.update');
Route::delete('kamar/{room}', [KamarController::class, 'destroy'])->name('kamar.destroy');

Route::get('properti/baru', [PropertiController::class, 'create'])->name('properti.create');
Route::post('properti', [PropertiController::class, 'store'])->name('properti.store');
Route::get('properti/{property}/ubah', [PropertiController::class, 'edit'])->name('properti.edit');
Route::put('properti/{property}', [PropertiController::class, 'update'])->name('properti.update');
Route::delete('properti/{property}', [PropertiController::class, 'destroy'])->name('properti.destroy');

// Penyewa
Route::get('penyewa', [PenyewaController::class, 'index'])->name('penyewa.index');
Route::get('penyewa/baru', [PenyewaController::class, 'create'])->name('penyewa.create');
Route::post('penyewa', [PenyewaController::class, 'store'])->name('penyewa.store');
Route::get('penyewa/{tenant}/ubah', [PenyewaController::class, 'edit'])->name('penyewa.edit');
Route::put('penyewa/{tenant}', [PenyewaController::class, 'update'])->name('penyewa.update');
Route::delete('penyewa/{tenant}', [PenyewaController::class, 'destroy'])->name('penyewa.destroy');

// Kontrak sewa
Route::get('kontrak', [KontrakController::class, 'index'])->name('kontrak.index');
Route::get('kontrak/baru', [KontrakController::class, 'create'])->name('kontrak.create');
Route::post('kontrak', [KontrakController::class, 'store'])->name('kontrak.store');
Route::post('kontrak/{contract}/akhiri', [KontrakController::class, 'end'])->name('kontrak.end');

// Tagihan & pembayaran
Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
Route::post('tagihan/terbitkan', [ProsesTagihanController::class, 'store'])->name('tagihan.terbitkan');
Route::get('tagihan/proses/{invoiceRun}', [ProsesTagihanController::class, 'show'])->name('tagihan.proses');
Route::get('tagihan/{invoice}', [TagihanController::class, 'show'])->name('tagihan.show');
Route::post('tagihan/{invoice}/bayar', [TagihanController::class, 'bayar'])->name('tagihan.bayar');

Route::get('tunggakan', TunggakanController::class)->name('tunggakan');
