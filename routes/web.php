<?php

use App\Contracts\Services\RateServiceInterface;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn (RateServiceInterface $rates) => Inertia::render('Rates', [
    'rate' => $rates->getRate(),
]));
