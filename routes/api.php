<?php

use App\Http\Controllers\RateController;
use Illuminate\Support\Facades\Route;

Route::get('/rates', [RateController::class, 'index'])->name('api.rates.index');