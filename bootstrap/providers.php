<?php

use App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider;
use App\Core\Infrastructure\Providers\CoreServiceProvider;
use App\Modules\Akademik\Infrastructure\AkademikServiceProvider;
use App\Modules\Chat\Infrastructure\Providers\ChatServiceProvider;
use App\Modules\DMS\Infrastructure\DMSServiceProvider;
use App\Modules\EOffice\Infrastructure\EOfficeServiceProvider;
use App\Modules\Feeder\Infrastructure\FeederServiceProvider;
use App\Modules\Helpdesk\Infrastructure\HelpdeskServiceProvider;
use App\Modules\HR\Infrastructure\HRServiceProvider;
use App\Modules\IAM\Infrastructure\IAMServiceProvider;
use App\Modules\Keuangan\Infrastructure\KeuanganServiceProvider;
use App\Modules\Library\Infrastructure\LibraryServiceProvider;
use App\Modules\LMS\Infrastructure\LMSServiceProvider;
use App\Modules\Mahasiswa\Infrastructure\MahasiswaServiceProvider;
use App\Modules\Master\Infrastructure\MasterServiceProvider;
use App\Modules\PMB\Infrastructure\PMBServiceProvider;
use App\Modules\Sarpras\Infrastructure\SarprasServiceProvider;
use App\Modules\Shared\Infrastructure\SharedServiceProvider;
use App\Modules\Survey\Infrastructure\SurveyServiceProvider;
use App\Modules\System\Infrastructure\SystemServiceProvider;
use App\Modules\Tenant\Infrastructure\TenantServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    CoreServiceProvider::class,
    IAMServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    CoreDevToolsServiceProvider::class,
    MasterServiceProvider::class,
    HRServiceProvider::class,
    AkademikServiceProvider::class,
    TenantServiceProvider::class,
    PMBServiceProvider::class,
    SharedServiceProvider::class,
    ChatServiceProvider::class,
    SystemServiceProvider::class,
    KeuanganServiceProvider::class,
    SarprasServiceProvider::class,
    MahasiswaServiceProvider::class,
    LMSServiceProvider::class,
    FeederServiceProvider::class,
    DMSServiceProvider::class,
    HelpdeskServiceProvider::class,
    SurveyServiceProvider::class,
    LibraryServiceProvider::class,
    EOfficeServiceProvider::class,
];
