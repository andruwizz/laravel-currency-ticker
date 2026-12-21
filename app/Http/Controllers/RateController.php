<?php

namespace App\Http\Controllers;

use App\Contracts\Services\RateServiceInterface;
use App\Http\Resources\RateResource;

class RateController extends Controller
{
    public function __construct(private readonly RateServiceInterface $rateService)
    {}

    /**
     * Display a listing of the resource.
     * 
     * @return \App\Http\Resources\RateResource
     */
    public function index(): RateResource
    {
        $rate = $this->rateService->getRate();

        return new RateResource($rate);
    }
}
