<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogTemperatureController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart');
Route::get('/dashboard/latest', [DashboardController::class, 'latest'])->name('dashboard.latest');

Route::get('/log-temperatures', [LogTemperatureController::class, 'index'])->name('log-temperatures.index');
Route::get('/log-temperatures/data', [LogTemperatureController::class, 'data'])->name('log-temperatures.data');
