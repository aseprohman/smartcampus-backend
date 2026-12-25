<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Jadwal\GeneratorController;
use Illuminate\Support\Facades\Route;

Route::prefix('jadwal')
    ->name('jadwal.generator.')
    ->controller(GeneratorController::class)
    ->group(function (): void {
        Route::post('prepare-config', 'prepareConfig')
            ->name('prepare-config')
            ->middleware('permission:akademik.jadwal.generator.prepare_config');

        Route::post('prepare-program-kuliah', 'prepareProgramKuliah')
            ->name('prepare-program-kuliah')
            ->middleware('permission:akademik.jadwal.generator.prepare_program_kuliah');

        Route::post('generate', 'generateJadwal')
            ->name('generate')
            ->middleware('permission:akademik.jadwal.generator.generate');

        Route::get('generate/{jobId}', 'generateJadwalStatus')
            ->whereUuid('jobId')
            ->name('generate-status')
            ->middleware('permission:akademik.jadwal.generator.generate');

        Route::post('preview', 'previewJadwal')
            ->name('preview')
            ->middleware('permission:akademik.jadwal.generator.preview');
    });
