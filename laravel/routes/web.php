<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetaniApplicationController;
use App\Models\HalamanStatis;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\DukunganController;

Route::get('/', function () {
    return view('beranda');
})->name('beranda');

Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{produk}', [KatalogController::class, 'show'])->name('katalog.show');

Route::get('/daftar', [AuthController::class, 'createRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register'])->name('daftar.store');
Route::get('/masuk', [AuthController::class, 'createLogin'])->name('masuk');
Route::post('/masuk', [AuthController::class, 'login'])->name('masuk.store');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('keluar');

Route::middleware('auth')->group(function () {
    Route::get('/petani-mitra/pengajuan', [PetaniApplicationController::class, 'create'])->name('petani.pengajuan');
    Route::post('/petani-mitra/pengajuan', [PetaniApplicationController::class, 'store'])->name('petani.pengajuan.store');
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/katalog/{produk}/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::delete('/keranjang/{item}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{pesanan}/dikirim', [PesananController::class, 'dikirim'])->name('pesanan.dikirim');
    Route::post('/pesanan/{pesanan}/terima', [PesananController::class, 'terima'])->name('pesanan.terima');
    Route::post('/pesanan/{pesanan}/teruskan-dana', [PesananController::class, 'teruskanDana'])->name('pesanan.teruskan-dana');
    Route::get('/dukung', [DukunganController::class, 'create'])->name('dukung.create');
    Route::post('/dukung', [DukunganController::class, 'store'])->name('dukung.store');
});

Route::post('/midtrans/notifikasi', [MidtransWebhookController::class, 'handle'])->name('midtrans.notifikasi');

Route::get('/syarat-ketentuan', function () {
    return view('hukum', [
        'halaman' => HalamanStatis::where('slug', 'syarat-ketentuan')->first(),
    ]);
})->name('hukum.syarat');

Route::get('/kebijakan-privasi', function () {
    return view('hukum', [
        'halaman' => HalamanStatis::where('slug', 'kebijakan-privasi')->first(),
    ]);
})->name('hukum.privasi');
