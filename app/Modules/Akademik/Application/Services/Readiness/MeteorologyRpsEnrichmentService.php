<?php

namespace App\Modules\Akademik\Application\Services\Readiness;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class MeteorologyRpsEnrichmentService
{
    private const CURRICULUM_ID = 84;
    private const ACADEMIC_PERIOD_ID = 55;

    public function __construct(
        private TransactionManagerInterface $transactions,
    ) {}

    /** @return array<string, int|bool> */
    public function enrich(bool $dryRun = false): array
    {
        $coursePlans = $this->coursePlans();
        $this->assertCatalogCoverage();

        if ($dryRun) {
            return [
                'dry_run' => true,
                'course_plans' => $coursePlans->count(),
                'meetings_to_update' => $coursePlans->count() * 16,
                'assessment_meetings' => $coursePlans->count() * 7,
                'expected_assessment_weight' => 100,
            ];
        }

        return $this->transactions->run(function () use ($coursePlans): array {
            $result = [
                'dry_run' => false,
                'course_plans_updated' => 0,
                'meetings_updated' => 0,
                'assessment_meetings_updated' => 0,
                'assessment_components_created' => 0,
                'assessment_components_updated' => 0,
                'outcome_links_created' => 0,
            ];

            $assessmentMethodIds = DB::table('obe_metode_assesment')
                ->whereNull('deleted_at')
                ->pluck('id', 'metode');

            foreach ($coursePlans as $coursePlan) {
                $profile = $this->courseProfiles()[$coursePlan->kode] ?? null;
                if ($profile === null) {
                    throw new RuntimeException("Profil pembelajaran {$coursePlan->kode} belum tersedia.");
                }

                $outcomes = $this->outcomes((int) $coursePlan->id_kurikulum_matkul);
                $meetings = DB::table('obe_rps_pertemuan')
                    ->where('id_obe_rps', $coursePlan->rps_id)
                    ->whereNull('deleted_at')
                    ->orderBy('minggu_ke')
                    ->get();

                if ($meetings->count() !== 16) {
                    throw new RuntimeException("RPS {$coursePlan->kode} tidak memiliki tepat 16 pertemuan.");
                }

                $assessmentPlan = $this->assessmentPlan($profile['assessment_profile']);
                $componentWeights = [];

                foreach ($meetings as $meeting) {
                    $week = (int) $meeting->minggu_ke;
                    $outcome = $outcomes[($week - 1) % $outcomes->count()];
                    $caseStudy = $profile['cases'][($week - 1) % count($profile['cases'])];
                    $assessment = $assessmentPlan[$week] ?? null;
                    $methodNames = $profile['method_sets'][($week - 1) % count($profile['method_sets'])];
                    $method = implode(', ', $methodNames);

                    $attributes = [
                        'materi' => $this->material($coursePlan, $outcome, $caseStudy, $assessment),
                        'metode' => $method,
                        'aktivitas' => $this->activity($coursePlan, $outcome, $caseStudy, $week, $assessment),
                        'estimasi_waktu' => max(50, (int) $coursePlan->sks * 50),
                        'is_assesment' => $assessment !== null,
                        'id_obe_metode_assesment' => $assessment === null
                            ? null
                            : $assessmentMethodIds->get($assessment['method']),
                        'is_group_based' => $assessment['group'] ?? false,
                        'is_rubric_based' => $assessment['rubric'] ?? false,
                        'updated_at' => now(),
                    ];

                    DB::table('obe_rps_pertemuan')->where('id', $meeting->id)->update($attributes);
                    $result['meetings_updated']++;

                    if ($assessment !== null) {
                        $result['assessment_meetings_updated']++;
                        $componentWeights[$assessment['method']] =
                            ($componentWeights[$assessment['method']] ?? 0) + $assessment['weight'];
                    }

                    $links = in_array($week, [8, 16], true) ? $outcomes : collect([$outcome]);
                    foreach ($links as $link) {
                        $exists = DB::table('obe_rps_pertemuan_cpmk')
                            ->where('id_obe_rps_pertemuan', $meeting->id)
                            ->where('id_obe_cpmk_cpl', $link->link_id)
                            ->whereNull('deleted_at')
                            ->exists();

                        if (! $exists) {
                            DB::table('obe_rps_pertemuan_cpmk')->insert([
                                'id_obe_rps_pertemuan' => $meeting->id,
                                'id_obe_cpmk_cpl' => $link->link_id,
                                'id_obe_sub_cpmk' => null,
                                'created_at' => now(),
                            ]);
                            $result['outcome_links_created']++;
                        }
                    }
                }

                if (array_sum($componentWeights) !== 100) {
                    throw new RuntimeException("Bobot asesmen {$coursePlan->kode} tidak berjumlah 100%.");
                }

                foreach ($componentWeights as $methodName => $weight) {
                    $methodId = (int) $assessmentMethodIds->get($methodName);
                    $flags = $this->assessmentFlags($methodName);
                    $component = DB::table('obe_assesment_component')
                        ->where('id_obe_rps', $coursePlan->rps_id)
                        ->where('id_obe_metode_assesment', $methodId)
                        ->whereNull('deleted_at')
                        ->first(['id']);

                    $attributes = [
                        'bobot_nilai_akhir' => $weight,
                        'skor_maksimal' => 100,
                        'is_rubric_based' => $flags['rubric'],
                        'is_group_task' => $flags['group'],
                        'updated_at' => now(),
                    ];

                    if ($component === null) {
                        DB::table('obe_assesment_component')->insert([
                            'id_obe_rps' => $coursePlan->rps_id,
                            'id_obe_metode_assesment' => $methodId,
                            ...$attributes,
                            'created_at' => now(),
                        ]);
                        $result['assessment_components_created']++;
                    } else {
                        DB::table('obe_assesment_component')->where('id', $component->id)->update($attributes);
                        $result['assessment_components_updated']++;
                    }
                }

                DB::table('obe_rps')->where('id', $coursePlan->rps_id)->update([
                    'deskripsi' => 'RPS berbasis kasus lapangan, CPMK, dan CPL Kurikulum 2024 Program Studi Meteorologi; memerlukan review dan persetujuan dosen penyusun.',
                    'status' => 'draft',
                    'updated_at' => now(),
                ]);
                $result['course_plans_updated']++;
            }

            return $result;
        });
    }

    /** @return Collection<int, object> */
    private function coursePlans(): Collection
    {
        $plans = DB::table('obe_rps as r')
            ->join('m_kurikulum_matkul as km', 'km.id', '=', 'r.id_kurikulum_matkul')
            ->join('m_matkul as mk', 'mk.id', '=', 'km.id_matkul')
            ->join('jadwal_kelas_matkul as j', function ($join): void {
                $join->on('j.id_matkul', '=', 'mk.id')
                    ->where('j.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
                    ->whereNull('j.deleted_at');
            })
            ->where('km.id_kurikulum', self::CURRICULUM_ID)
            ->where('r.id_tahun_akademik', self::ACADEMIC_PERIOD_ID)
            ->whereNull('r.deleted_at')
            ->whereNull('km.deleted_at')
            ->groupBy('r.id', 'km.id', 'mk.kode', 'mk.nama_matkul_ind')
            ->orderBy('mk.kode')
            ->get([
                'r.id as rps_id',
                'km.id as id_kurikulum_matkul',
                'mk.kode',
                'mk.nama_matkul_ind',
                DB::raw('max(j.sks) as sks'),
            ]);

        if ($plans->count() !== 19) {
            throw new RuntimeException("Diharapkan 19 RPS Meteorologi terjadwal, ditemukan {$plans->count()}.");
        }

        return $plans;
    }

    /** @return Collection<int, object> */
    private function outcomes(int $curriculumCourseId): Collection
    {
        $outcomes = DB::table('obe_cpmk as c')
            ->join('obe_cpmk_cpl as cc', 'cc.id_obe_cpmk', '=', 'c.id')
            ->join('obe_cpl as cpl', 'cpl.id', '=', 'cc.id_obe_cpl')
            ->where('c.id_kurikulum_matkul', $curriculumCourseId)
            ->whereNull('c.deleted_at')
            ->orderBy('c.urutan')
            ->orderBy('c.id')
            ->get([
                'cc.id as link_id',
                'c.kode as cpmk_code',
                'c.deskripsi as cpmk_description',
                'c.indikator',
                'cpl.kode as cpl_code',
                'cpl.deskripsi as cpl_description',
            ]);

        if ($outcomes->isEmpty()) {
            throw new RuntimeException("CPMK/CPL untuk kurikulum mata kuliah {$curriculumCourseId} tidak ditemukan.");
        }

        return $outcomes;
    }

    private function assertCatalogCoverage(): void
    {
        $learningMethods = DB::table('obe_metode_pembelajaran')
            ->whereNull('deleted_at')
            ->pluck('metode')
            ->all();
        $assessmentMethods = DB::table('obe_metode_assesment')
            ->whereNull('deleted_at')
            ->pluck('metode')
            ->all();

        foreach ($this->courseProfiles() as $profile) {
            foreach ($profile['method_sets'] as $methodSet) {
                foreach ($methodSet as $method) {
                    if (! in_array($method, $learningMethods, true)) {
                        throw new RuntimeException("Metode pembelajaran {$method} tidak tersedia di katalog.");
                    }
                }
            }

            foreach ($this->assessmentPlan($profile['assessment_profile']) as $assessment) {
                if (! in_array($assessment['method'], $assessmentMethods, true)) {
                    throw new RuntimeException("Metode asesmen {$assessment['method']} tidak tersedia di katalog.");
                }
            }
        }
    }

    /** @return array<int, array{method: string, weight: int, group?: bool, rubric?: bool}> */
    private function assessmentPlan(string $profile): array
    {
        return match ($profile) {
            'theory' => [
                3 => ['method' => 'Kuis', 'weight' => 5],
                5 => ['method' => 'Tugas Individu', 'weight' => 10],
                7 => ['method' => 'Studi Kasus', 'weight' => 15, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 20],
                11 => ['method' => 'Tugas Kelompok', 'weight' => 15, 'group' => true, 'rubric' => true],
                14 => ['method' => 'Presentasi', 'weight' => 10, 'group' => true, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 25],
            ],
            'analytical' => [
                3 => ['method' => 'Kuis', 'weight' => 5],
                5 => ['method' => 'Tugas Individu', 'weight' => 10],
                7 => ['method' => 'Studi Kasus', 'weight' => 15, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 20],
                11 => ['method' => 'Proyek', 'weight' => 20, 'group' => true, 'rubric' => true],
                14 => ['method' => 'Presentasi', 'weight' => 10, 'group' => true, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 20],
            ],
            'laboratory' => [
                2 => ['method' => 'Observasi Kinerja', 'weight' => 10, 'rubric' => true],
                4 => ['method' => 'Praktikum', 'weight' => 15, 'group' => true, 'rubric' => true],
                6 => ['method' => 'Laporan Praktikum', 'weight' => 10, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 15],
                11 => ['method' => 'Praktikum', 'weight' => 15, 'group' => true, 'rubric' => true],
                14 => ['method' => 'Laporan Praktikum', 'weight' => 15, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 20],
            ],
            'project' => [
                3 => ['method' => 'Proposal', 'weight' => 10, 'group' => true, 'rubric' => true],
                6 => ['method' => 'Tugas Kelompok', 'weight' => 10, 'group' => true, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 15],
                11 => ['method' => 'Proyek', 'weight' => 30, 'group' => true, 'rubric' => true],
                14 => ['method' => 'Presentasi', 'weight' => 15, 'group' => true, 'rubric' => true],
                15 => ['method' => 'Peer Assessment', 'weight' => 5, 'group' => true, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 15],
            ],
            'professional' => [
                2 => ['method' => 'Logbook', 'weight' => 15, 'rubric' => true],
                4 => ['method' => 'Observasi Kinerja', 'weight' => 15, 'rubric' => true],
                6 => ['method' => 'Penilaian Sikap', 'weight' => 10, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 10],
                11 => ['method' => 'Proyek', 'weight' => 15, 'rubric' => true],
                14 => ['method' => 'Portofolio', 'weight' => 20, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 15],
            ],
            'research' => [
                3 => ['method' => 'Makalah', 'weight' => 10, 'rubric' => true],
                5 => ['method' => 'Proposal', 'weight' => 20, 'rubric' => true],
                7 => ['method' => 'Presentasi', 'weight' => 10, 'rubric' => true],
                8 => ['method' => 'UTS', 'weight' => 10],
                11 => ['method' => 'Proyek', 'weight' => 20, 'rubric' => true],
                14 => ['method' => 'Seminar', 'weight' => 15, 'rubric' => true],
                16 => ['method' => 'UAS', 'weight' => 15],
            ],
            default => throw new RuntimeException("Profil asesmen {$profile} tidak dikenali."),
        };
    }

    /** @return array{group: bool, rubric: bool} */
    private function assessmentFlags(string $method): array
    {
        return [
            'group' => in_array($method, ['Tugas Kelompok', 'Proyek', 'Peer Assessment'], true),
            'rubric' => in_array($method, [
                'Studi Kasus', 'Tugas Kelompok', 'Presentasi', 'Observasi Kinerja', 'Praktikum',
                'Laporan Praktikum', 'Proposal', 'Proyek', 'Peer Assessment', 'Logbook',
                'Penilaian Sikap', 'Portofolio', 'Makalah', 'Seminar',
            ], true),
        ];
    }

    private function material(object $course, object $outcome, string $caseStudy, ?array $assessment): string
    {
        $prefix = $assessment === null ? 'Kajian kasus' : 'Asesmen '.$assessment['method'];

        return $this->limit(
            "{$prefix}: {$caseStudy}. Fokus {$outcome->cpmk_code}: {$outcome->cpmk_description}",
            500,
        );
    }

    private function activity(
        object $course,
        object $outcome,
        string $caseStudy,
        int $week,
        ?array $assessment,
    ): string {
        if ($assessment !== null) {
            return $this->limit(
                "Mahasiswa menyelesaikan {$assessment['method']} berbasis {$caseStudy}, menyajikan bukti untuk {$outcome->cpmk_code}, dan menunjukkan kontribusi terhadap {$outcome->cpl_code}: {$outcome->cpl_description}",
                500,
            );
        }

        $templates = [
            1 => 'Menginventarisasi fenomena, variabel, sumber data, dan asumsi awal; hasilnya disusun sebagai peta konsep.',
            2 => 'Memeriksa kualitas data, satuan, metadata, missing value, dan representativitas sebelum melakukan analisis.',
            4 => 'Mereproduksi prosedur analisis pada sampel data lalu membandingkan hasil antarkelompok.',
            6 => 'Menguji sensitivitas hasil terhadap perubahan parameter, metode, atau skenario kondisi atmosfer.',
            9 => 'Mengintegrasikan observasi, radar/satelit, model, atau literatur menjadi diagnosis berbasis bukti.',
            10 => 'Menyusun alternatif solusi dan memilih pendekatan dengan kriteria ilmiah, operasional, dan etis.',
            12 => 'Melakukan verifikasi silang, analisis ketidakpastian, dan identifikasi sumber kesalahan hasil.',
            13 => 'Menerjemahkan hasil teknis menjadi produk informasi yang sesuai dengan kebutuhan pengguna.',
            15 => 'Melakukan peer review, memperbaiki analisis, dan menyusun refleksi atas keterbatasan metode.',
        ];
        $instruction = $templates[$week]
            ?? 'Menganalisis kasus secara kolaboratif, mendokumentasikan proses, dan mempresentasikan interpretasi ilmiah.';

        return $this->limit(
            "{$instruction} Kasus: {$caseStudy}. Luaran harus membuktikan {$outcome->cpmk_code} dan mendukung {$outcome->cpl_code}.",
            500,
        );
    }

    private function limit(string $value, int $length): string
    {
        return mb_strlen($value) <= $length
            ? $value
            : rtrim(mb_substr($value, 0, $length - 1)).'…';
    }

    /**
     * @return array<string, array{assessment_profile: string, cases: array<int, string>, method_sets: array<int, array<int, string>>}>
     */
    private function courseProfiles(): array
    {
        $theory = [
            ['Ceramah Interaktif', 'Flipped Classroom', 'Diskusi Kelompok'],
            ['Problem Based Learning', 'Studi Kasus', 'Collaborative Learning'],
            ['Inquiry Based Learning', 'Discovery Learning', 'Tutorial'],
            ['Studi Kasus', 'Peer Teaching', 'Seminar'],
        ];
        $analytical = [
            ['Ceramah Interaktif', 'Tutorial', 'Flipped Classroom'],
            ['Problem Based Learning', 'Simulasi dan Pemodelan', 'Tutorial'],
            ['Discovery Learning', 'Simulasi dan Pemodelan', 'Pembelajaran Mandiri'],
            ['Studi Kasus', 'Collaborative Learning', 'Peer Teaching'],
        ];
        $laboratory = [
            ['Demonstrasi', 'Praktikum Laboratorium', 'Cooperative Learning'],
            ['Inquiry Based Learning', 'Praktikum Laboratorium', 'Collaborative Learning'],
            ['Discovery Learning', 'Praktik Lapangan', 'Diskusi Kelompok'],
            ['Project Based Learning', 'Praktikum Laboratorium', 'Peer Teaching'],
        ];
        $project = [
            ['Problem Based Learning', 'FGD', 'Studi Kasus'],
            ['Project Based Learning', 'Collaborative Learning', 'Tutorial'],
            ['Simulasi dan Pemodelan', 'Cooperative Learning', 'Peer Teaching'],
            ['Seminar', 'Peer Teaching', 'Diskusi Kelompok'],
        ];
        $professional = [
            ['Praktik Lapangan', 'Demonstrasi', 'Collaborative Learning'],
            ['Problem Based Learning', 'Studi Kasus', 'Role Play'],
            ['Project Based Learning', 'Pembelajaran Mandiri', 'Tutorial'],
            ['Seminar', 'FGD', 'Peer Teaching'],
        ];
        $research = [
            ['Inquiry Based Learning', 'Pembelajaran Mandiri', 'Tutorial'],
            ['Discovery Learning', 'FGD', 'Collaborative Learning'],
            ['Project Based Learning', 'Studi Kasus', 'Peer Teaching'],
            ['Seminar', 'Peer Teaching', 'Diskusi Kelompok'],
        ];

        return [
            'ME2001' => ['assessment_profile' => 'theory', 'method_sets' => $theory, 'cases' => [
                'analisis unsur cuaca dari AWS dan observasi permukaan Bandung',
                'diagnosis hujan lebat perkotaan Jakarta dari observasi, radar, dan satelit',
                'penyusunan weather briefing untuk kegiatan penerbangan dan masyarakat',
                'evaluasi konsistensi tekanan, suhu, kelembapan, angin, dan curah hujan harian',
            ]],
            'ME2002' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'neraca energi permukaan pada fenomena pulau panas perkotaan',
                'mikrofisika awan konvektif penyebab hujan ekstrem',
                'interpretasi suhu puncak awan Himawari dan radiasi keluar atmosfer',
                'pengaruh aerosol, kelembapan, dan stabilitas terhadap visibilitas serta presipitasi',
            ]],
            'ME2003' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'formulasi adveksi dan difusi temperatur di atmosfer',
                'perhitungan gradien tekanan dan angin geostrofik',
                'analisis divergensi, vortisitas, dan sirkulasi pada grid cuaca',
                'interpretasi persamaan hidrostatik dan kontinuitas massa',
            ]],
            'ME2004' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'analisis Fourier untuk siklus diurnal curah hujan',
                'solusi persamaan difusi panas lapisan batas atmosfer',
                'transformasi Laplace pada respons instrumen meteorologi',
                'evaluasi kestabilan dan galat solusi model fisis atmosfer',
            ]],
            'ME2005' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'quality control deret waktu AWS dengan missing value dan outlier',
                'pemodelan distribusi peluang curah hujan ekstrem',
                'regresi hubungan ENSO, IOD, dan anomali hujan Indonesia',
                'verifikasi prakiraan probabilistik menggunakan reliability dan skill score',
            ]],
            'ME2006' => ['assessment_profile' => 'laboratory', 'method_sets' => $laboratory, 'cases' => [
                'kalibrasi termohigrometer, barometer, dan penakar hujan',
                'pengamatan arah serta kecepatan angin dengan anemometer',
                'pengolahan data radiosonde dan profil vertikal atmosfer',
                'validasi logsheet observasi dan penyusunan laporan sesuai prosedur keselamatan',
            ]],
            'ME3001' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'analisis sinoptik hujan lebat dan banjir Jabodetabek',
                'diagnosis hujan dan angin kencang Melawi menggunakan radar dan satelit',
                'identifikasi monsoon surge, shearline, dan konvergensi di Indonesia',
                'penyusunan prakiraan berbasis sounding, peta tekanan, radar, satelit, dan NWP',
            ]],
            'ME3002' => ['assessment_profile' => 'theory', 'method_sets' => $theory, 'cases' => [
                'dampak ENSO dan IOD terhadap anomali curah hujan Indonesia',
                'propagasi MJO dan peningkatan konveksi di Maritime Continent',
                'interaksi monsun, ITCZ, dan sirkulasi lokal darat-laut',
                'evaluasi pengaruh gelombang tropis terhadap cuaca ekstrem regional',
            ]],
            'ME3003' => ['assessment_profile' => 'analytical', 'method_sets' => $analytical, 'cases' => [
                'simulasi WRF kejadian hujan lebat dengan dan tanpa asimilasi radar Lampung',
                'uji sensitivitas domain, resolusi grid, dan skema parameterisasi konveksi',
                'preprocessing data awal, running model, dan postprocessing keluaran WRF',
                'verifikasi prakiraan hujan model terhadap observasi stasiun dan radar',
            ]],
            'ME3004' => ['assessment_profile' => 'project', 'method_sets' => $project, 'cases' => [
                'rancangan sistem peringatan dini banjir berbasis hujan dan tinggi muka air',
                'arsitektur jaringan AWS dengan telemetri, quality control, dan redundansi',
                'dashboard integrasi observasi, radar, satelit, dan NWP untuk forecaster',
                'sistem informasi cuaca penerbangan dengan kebutuhan availability dan audit trail',
            ]],
            'ME3005' => ['assessment_profile' => 'project', 'method_sets' => $project, 'cases' => [
                'analisis biaya-manfaat pembangunan jaringan AWS kabupaten',
                'kelayakan investasi radar cuaca untuk mitigasi bencana hidrometeorologi',
                'model bisnis layanan prakiraan energi surya dan angin',
                'analisis sensitivitas biaya operasional, manfaat sosial, dan risiko proyek',
            ]],
            'ME3006' => ['assessment_profile' => 'laboratory', 'method_sets' => $laboratory, 'cases' => [
                'validasi curah hujan satelit TRMM atau GPM terhadap penakar hujan',
                'pengolahan reflektivitas radar menjadi estimasi hujan',
                'pipeline Python untuk quality control dan visualisasi data atmosfer',
                'pemetaan spasial anomali cuaca menggunakan GIS dan data stasiun',
            ]],
            'ME4071' => ['assessment_profile' => 'project', 'method_sets' => $project, 'cases' => [
                'nowcasting hujan berbasis radar dan machine learning',
                'pemetaan risiko cuaca ekstrem berbasis GIS',
                'analitik big data observasi atmosfer',
                'pengembangan produk informasi cuaca untuk pertanian presisi',
            ]],
            'ME4072' => ['assessment_profile' => 'project', 'method_sets' => $project, 'cases' => [
                'layanan iklim untuk pengelolaan sumber daya air',
                'prakiraan musiman untuk ketahanan pangan',
                'informasi cuaca untuk keselamatan transportasi',
                'evaluasi kualitas layanan meteorologi bagi pengguna sektoral',
            ]],
            'ME4073' => ['assessment_profile' => 'project', 'method_sets' => $project, 'cases' => [
                'fusi data radar, satelit, AWS, dan model numerik',
                'evaluasi teknologi sensor atmosfer dan remote sensing mutakhir',
                'perbandingan metode AI dan metode fisik untuk prakiraan cuaca',
                'rancangan solusi meteorologi operasional berbasis kebutuhan pengguna',
            ]],
            'ME4074' => ['assessment_profile' => 'research', 'method_sets' => $research, 'cases' => [
                'tinjauan ilmiah atribusi kejadian cuaca ekstrem',
                'perkembangan AI untuk prakiraan cuaca dan iklim',
                'ketidakpastian proyeksi perubahan iklim regional',
                'open science, reproducibility, dan etika penggunaan data atmosfer',
            ]],
            'ME4090' => ['assessment_profile' => 'professional', 'method_sets' => $professional, 'cases' => [
                'shift operasional observasi dan prakiraan pada unit layanan meteorologi',
                'pemeliharaan instrumen dan validasi data sesuai SOP organisasi',
                'penyusunan produk cuaca sektoral bersama pembimbing lapangan',
                'penanganan insiden kualitas data, komunikasi tim, dan dokumentasi teknis',
            ]],
            'ME4091' => ['assessment_profile' => 'research', 'method_sets' => $research, 'cases' => [
                'perumusan gap penelitian dari literatur meteorologi mutakhir',
                'desain penelitian validasi radar atau satelit terhadap observasi',
                'rancangan eksperimen sensitivitas model prediksi cuaca numerik',
                'seminar proposal, tanggapan reviewer, dan revisi metode penelitian',
            ]],
            'ME4E01' => ['assessment_profile' => 'research', 'method_sets' => $research, 'cases' => [
                'eksplorasi topik pilihan berbasis data cuaca dan iklim terbuka',
                'analisis kebutuhan pengguna terhadap produk meteorologi khusus',
                'penerapan metode pilihan pada studi kasus wilayah Indonesia',
                'penyusunan rekomendasi dan produk ilmiah yang dapat direproduksi',
            ]],
        ];
    }
}
