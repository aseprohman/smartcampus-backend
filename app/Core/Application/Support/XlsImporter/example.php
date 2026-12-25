<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Core XLS Importer Example
|--------------------------------------------------------------------------
|
| File ini hanya contoh referensi internal. Contoh utama di bawah
| menunjukkan pemanggilan command lewat Artisan facade agar module lain
| bisa menjalankan importer tanpa coupling ke detail implementasi.
|
*/

$mapping = [
    'sheet' => 'Mahasiswa',
    'header_row' => 1,
    'tables' => [
        [
            'table' => 'import_mahasiswa',
            'alias' => 'mahasiswa',
            'fields' => [
                'nim' => 'NIM',
                'nama' => 'Nama',
                'prodi_id' => [
                    'lookup' => [
                        'table' => 'ref_prodi',
                        'value_field' => 'id',
                        'filters' => [
                            'kode' => 'Kode Prodi',
                        ],
                    ],
                ],
                'fakultas_id' => [
                    'lookup' => [
                        'table' => 'ref_fakultas',
                        'value_field' => 'id',
                        'filters' => [
                            'id' => [
                                'lookup' => [
                                    'table' => 'ref_prodi',
                                    'value_field' => 'fakultas_id',
                                    'filters' => [
                                        'kode' => 'Kode Prodi',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'table' => 'import_kontak_mahasiswa',
            'alias' => 'kontak',
            'fields' => [
                'mahasiswa_id' => [
                    'context' => 'mahasiswa.id',
                    'cast' => 'int',
                ],
                'no_hp' => 'No HP',
            ],
        ],
    ],
];

$exitCode = Artisan::call('core:library:xls-importer', [
    'filename' => 'storage/app/imports/mahasiswa.xlsx',
    'arraymapping' => json_encode($mapping, JSON_THROW_ON_ERROR),
]);

$output = Artisan::output();

// $exitCode => 0 jika command berhasil dieksekusi.
// $output berisi ringkasan import dan daftar row yang gagal.
