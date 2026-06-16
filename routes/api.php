<?php

use App\Http\Controllers\DeviceDataController;
use Illuminate\Support\Facades\Route;

Route::post('/device/data', [DeviceDataController::class, 'store'])
    ->middleware('device.token');
