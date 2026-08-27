<?php

use App\Http\Controllers\ChartController;
use App\Http\Controllers\ChartPageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviationChartController;
use App\Http\Controllers\GuaranteeRecoveryController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\PlantProjectCodeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectPlantController;
use App\Http\Controllers\ProjectPlantReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->middleware(['auth', 'verified']);

Route::get('/charts', [ChartPageController::class, 'index'])->name('charts.index');
Route::get('/charts/index2', [ChartPageController::class, 'index2'])->name('charts.index2');
Route::get('/charts/contrast', [ChartController::class, 'contrast'])->name('charts.contrast');
Route::get('/charts/contrast2', [ChartController::class, 'contrast2'])->name('charts.contrast2');
Route::get('/charts/pie', [ChartPageController::class, 'pie'])->name('charts.pie');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/home', DashboardController::class)->middleware(['auth', 'verified']);

Route::middleware('auth')->group(function () {
    Route::get('/customer-codes', [PlantProjectCodeController::class, 'index'])->name('customer-codes.index');
    Route::post('/customer-codes', [PlantProjectCodeController::class, 'store'])->name('customer-codes.store');
    Route::put('/customer-codes/{customerCode}', [PlantProjectCodeController::class, 'update'])->name('customer-codes.update');

    Route::get('/guarantees/reminders', [GuaranteeRecoveryController::class, 'reminders'])
        ->name('guarantees.reminders');
    Route::get('/guarantees/summary', [GuaranteeRecoveryController::class, 'summary'])
        ->name('guarantees.summary');
    Route::get('/guarantees/summary/export', [GuaranteeRecoveryController::class, 'export'])
        ->name('guarantees.summary.export');

    Route::get('/plants', [PlantController::class, 'index'])->name('plants.index');
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/plants', [ProjectController::class, 'attachplant'])->name('projects.attach');
    Route::delete('/projects/{project}/plants/{plant}', [ProjectController::class, 'detachplant'])->name('projects.detach');

    Route::get('/data', [ProjectPlantController::class, 'index'])->name('data.index');
    Route::get('/data/export', [ProjectPlantController::class, 'export'])->name('data.export');
    Route::get('/data/import', [ProjectPlantController::class, 'import'])->name('data.import.form');
    Route::post('/data/import', [ProjectPlantController::class, 'storeImport'])->name('data.import.store');
    Route::get('/data/create', [ProjectPlantController::class, 'create'])->name('data.create');
    Route::get('/data/inheritance-defaults', [ProjectPlantController::class, 'inheritanceDefaults'])->name('data.inheritance-defaults');
    Route::post('/data', [ProjectPlantController::class, 'store'])->name('data.store');
    Route::get('/data/{projectPlant}/edit', [ProjectPlantController::class, 'edit'])->name('data.edit');
    Route::put('/data/{projectPlant}', [ProjectPlantController::class, 'update'])->name('data.update');
    Route::delete('/data/{projectPlant}', [ProjectPlantController::class, 'destroy'])->name('data.destroy');
    Route::get('/data/a', [ProjectPlantReportController::class, 'a'])->name('data.a');
    Route::get('/data/d', [ProjectPlantReportController::class, 'd'])->name('data.d');
    Route::get('/data/stat', [ProjectPlantReportController::class, 'stat'])->name('data.stat');
    Route::get('/charts/deviation/by-plant', [DeviationChartController::class, 'byPlant'])->name('charts.deviation.by-plant');
    Route::get('/charts/deviation/by-project', [DeviationChartController::class, 'byProject'])->name('charts.deviation.by-project');
    Route::get('/charts/deviation/data', [DeviationChartController::class, 'data'])->name('charts.deviation.data');
    Route::get('/charts/deviation/export', [DeviationChartController::class, 'export'])->name('charts.deviation.export');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
