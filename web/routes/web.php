<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HowItWorksController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\ModelController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RetentionActionController;
use App\Http\Controllers\RfmMatrixController;
use App\Http\Controllers\SegmentController;
use App\Http\Controllers\SimulationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'show'])->name('login');
    Route::post('/masuk', [LoginController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [OverviewController::class, 'index'])->name('ringkasan');
    Route::get('/prioritas', [PriorityController::class, 'index'])->name('prioritas.index');

    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('pelanggan.index');
    Route::get('/pelanggan/{customer}', [CustomerController::class, 'show'])->name('pelanggan.show');
    Route::post('/pelanggan/{customer}/hitung-ulang', [CustomerController::class, 'rescore'])->name('pelanggan.rescore');
    Route::post('/pelanggan/{customer}/tindakan', [RetentionActionController::class, 'store'])->name('tindakan.store');

    Route::get('/matriks-rfm', [RfmMatrixController::class, 'index'])->name('matriks.index');
    Route::get('/segmen', [SegmentController::class, 'index'])->name('segmen.index');

    Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice.index');
    Route::get('/invoice/baru', [InvoiceController::class, 'create'])->name('invoice.create');
    Route::post('/invoice', [InvoiceController::class, 'store'])->name('invoice.store');
    Route::get('/invoice/{invoice}', [InvoiceController::class, 'show'])->name('invoice.show');

    Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('rekomendasi.index');
    Route::post('/rekomendasi/keranjang', [RecommendationController::class, 'cart'])->name('rekomendasi.cart');

    Route::get('/simulasi', [SimulationController::class, 'index'])->name('simulasi.index');
    Route::get('/model', [ModelController::class, 'index'])->name('model.index');
    Route::post('/model/job/{job}', [ModelController::class, 'job'])->name('model.job');
    Route::get('/cara-kerja', HowItWorksController::class)->name('cara-kerja');

    Route::get('/lookup/produk', [LookupController::class, 'products'])->name('lookup.produk');
    Route::get('/lookup/pelanggan', [LookupController::class, 'customers'])->name('lookup.pelanggan');
});
