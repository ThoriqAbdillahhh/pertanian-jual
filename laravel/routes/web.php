<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DukunganController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PetaniApplicationController;
use App\Http\Controllers\UlasanController;
use App\Models\HalamanStatis;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('beranda');
})->name('beranda');

Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{produk}', [KatalogController::class, 'show'])->name('katalog.show');

Route::get('/daftar', [AuthController::class, 'createRegister'])->name('daftar');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('daftar.store');
Route::get('/masuk', [AuthController::class, 'createLogin'])->name('masuk');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('masuk.store');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('keluar');

Route::middleware('auth')->group(function () {
    Route::get('/petani-mitra/pengajuan', [PetaniApplicationController::class, 'create'])->name('petani.pengajuan');
    Route::post('/petani-mitra/pengajuan', [PetaniApplicationController::class, 'store'])->name('petani.pengajuan.store');
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/katalog/{produk}/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::delete('/keranjang/{item}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{pesanan}/bayar', [PesananController::class, 'bayar'])->middleware('throttle:10,1')->name('pesanan.bayar');
    Route::post('/pesanan/{pesanan}/dikirim', [PesananController::class, 'dikirim'])->name('pesanan.dikirim');
    Route::post('/pesanan/{pesanan}/terima', [PesananController::class, 'terima'])->name('pesanan.terima');
    Route::post('/pesanan/{pesanan}/teruskan-dana', [PesananController::class, 'teruskanDana'])->name('pesanan.teruskan-dana');
    Route::post('/pesanan-item/{item}/ulasan', [UlasanController::class, 'store'])->name('ulasan.store');
    Route::get('/dukung', [DukunganController::class, 'create'])->name('dukung.create');
    Route::post('/dukung', [DukunganController::class, 'store'])->name('dukung.store');
    Route::get('/dukung/tiket/{tiket}', [DukunganController::class, 'show'])->name('dukung.show');
    Route::post('/dukung/tiket/{tiket}/balasan', [DukunganController::class, 'reply'])->name('dukung.reply');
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
