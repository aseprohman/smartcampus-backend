<?php

use App\Modules\Akademik\Presentation\Http\Controllers\Mahasiswa\KelasController;
use Illuminate\Support\Facades\Route;

Route::prefix('mahasiswa/kelas')
    ->name('mahasiswa.kelas.')
    ->controller(KelasController::class)
    ->group(function (): void {
        Route::get('/', 'index')
            ->name('index')
            ->middleware('permission:akademik.mahasiswa.kelas.index');

        Route::get('{mahasiswaKelaId}', 'show')
            ->name('show')
            ->whereNumber('mahasiswaKelaId')
            ->middleware('permission:akademik.mahasiswa.kelas.show');

        Route::post('/', 'store')
            ->name('store')
            ->middleware('permission:akademik.mahasiswa.kelas.store');

        Route::put('{mahasiswaKelaId}', 'update')
            ->name('update')
            ->whereNumber('mahasiswaKelaId')
            ->middleware('permission:akademik.mahasiswa.kelas.update');

        Route::delete('{mahasiswaKelaId}', 'destroy')
            ->name('destroy')
            ->whereNumber('mahasiswaKelaId')
            ->middleware('permission:akademik.mahasiswa.kelas.destroy');
    });