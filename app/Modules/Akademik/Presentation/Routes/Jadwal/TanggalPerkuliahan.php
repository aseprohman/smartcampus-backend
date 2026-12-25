<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\TanggalPerkuliahanController;
use Illuminate\Support\Facades\Route;

Route::post('jadwal/tanggal-perkuliahan/generate', [TanggalPerkuliahanController::class, 'store'])
    ->name('jadwal.tanggal-perkuliahan.generate')
    ->middleware('permission:akademik.jadwal.generator.generate');
