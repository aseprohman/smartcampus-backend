<?php

namespace App\Core\Infrastructure\Providers;

use App\Core\Application\Commands\CopyBeasiswaPenerimaCommand;
use App\Core\Application\Commands\CopyMahasiswaBiayaKuliahCommand;
use App\Core\Application\Commands\CopyMahasiswaCommand;
use App\Core\Application\Commands\CopyMahasiswaPembayaranCommand;
use App\Core\Application\Commands\CoreLibraryXlsImporterCommand;
use App\Core\Application\Commands\NormalizeTahunAkademikIdsCommand;
use App\Core\Application\Commands\StartBackgroundStackCommand;
use App\Core\Application\Commands\SyncSystemFeaturesCommand;
use App\Core\Application\Http\Middleware\ForceJsonResponse;
use App\Core\Application\Http\Middleware\RequestIdMiddleware;
use App\Core\Application\Http\Middleware\SecurityHeadersMiddleware;
use App\Core\Application\Payment\MidtransPaymentAvailabilityService;
use App\Core\Application\Payment\PaymentChannelServiceResolver;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaSourceReaderInterface;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaTargetRepositoryInterface;
use App\Core\Application\Support\DataCopy\DatabaseBeasiswaPenerimaTargetRepository;
use App\Core\Application\Support\DataCopy\DatabaseMahasiswaBiayaKuliahTargetRepository;
use App\Core\Application\Support\DataCopy\DatabaseMahasiswaPembayaranTargetRepository;
use App\Core\Application\Support\DataCopy\DatabaseMahasiswaSyncTargetRepository;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceReaderInterface;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahTargetRepositoryInterface;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranSourceReaderInterface;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranTargetRepositoryInterface;
use App\Core\Application\Support\DataCopy\MahasiswaSyncSourceGatewayInterface;
use App\Core\Application\Support\DataCopy\MahasiswaSyncTargetRepositoryInterface;
use App\Core\Application\Support\DataCopy\PdoBeasiswaPenerimaSourceReader;
use App\Core\Application\Support\DataCopy\PdoMahasiswaBiayaKuliahSourceReader;
use App\Core\Application\Support\DataCopy\PdoMahasiswaPembayaranSourceReader;
use App\Core\Application\Support\DataCopy\PdoMahasiswaSyncSourceGateway;
use App\Core\Application\Support\Holidays\IndonesianHolidayProviderInterface;
use App\Core\Application\Support\Programmability\DatabaseObjectIntrospectorInterface;
use App\Core\Application\Support\Programmability\PostgresDatabaseObjectIntrospector;
use App\Core\Application\Support\Scaffolding\DatabaseSchemaInspector;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use App\Core\Application\Support\TahunAkademikNormalization\DatabaseTahunAkademikNormalizationRepository;
use App\Core\Application\Support\TahunAkademikNormalization\TahunAkademikNormalizationRepositoryInterface;
use App\Core\Domain\Contracts\Payment\MidtransPaymentAvailabilityInterface;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentGatewayClientInterface;
use App\Core\Domain\Contracts\Payment\PaymentVendorCredentialResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentWebhookVerifierInterface;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Domain\Contracts\XlsImporter\SpreadsheetReaderInterface;
use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Core\Infrastructure\Integrations\TanggalMerah\TanggalMerahHolidayClient;
use App\Core\Infrastructure\Observability\HealthCheckService;
use App\Core\Infrastructure\Observability\SlowQueryLogger;
use App\Core\Infrastructure\Payment\Midtrans\EnvMidtransVendorCredentialResolver;
use App\Core\Infrastructure\Payment\Midtrans\MidtransApiGatewayClient;
use App\Core\Infrastructure\Payment\Midtrans\MidtransWebhookVerifier;
use App\Core\Infrastructure\XlsImporter\PhpSpreadsheetReader;
use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Application\Registry\WorkflowSubjectAdapterRegistry;
use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Infrastructure\Persistence\PostgresWorkflowRepository;
use App\Core\Workflow\Infrastructure\Resolvers\UsersByRoleResolver;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ActorResolverRegistry::class);
        $this->app->singleton(ActorDataSourceRegistry::class);
        $this->app->singleton(WorkflowSubjectAdapterRegistry::class);
        $this->app->singleton(WorkflowActionRegistry::class);
        $this->app->bind(WorkflowRepositoryInterface::class, PostgresWorkflowRepository::class);
        $this->app->bind(TransactionManagerInterface::class, DatabaseTransactionManager::class);
        $this->app->bind(IndonesianHolidayProviderInterface::class, TanggalMerahHolidayClient::class);
        $this->app->bind(SchemaInspectorInterface::class, DatabaseSchemaInspector::class);
        $this->app->bind(DatabaseObjectIntrospectorInterface::class, PostgresDatabaseObjectIntrospector::class);
        $this->app->bind(SpreadsheetReaderInterface::class, PhpSpreadsheetReader::class);
        $this->app->bind(PaymentChannelServiceResolverInterface::class, PaymentChannelServiceResolver::class);
        $this->app->bind(MidtransPaymentAvailabilityInterface::class, MidtransPaymentAvailabilityService::class);
        $this->app->bind(PaymentGatewayClientInterface::class, MidtransApiGatewayClient::class);
        $this->app->bind(PaymentVendorCredentialResolverInterface::class, EnvMidtransVendorCredentialResolver::class);
        $this->app->bind(PaymentWebhookVerifierInterface::class, MidtransWebhookVerifier::class);
        $this->app->bind(MahasiswaBiayaKuliahSourceReaderInterface::class, PdoMahasiswaBiayaKuliahSourceReader::class);
        $this->app->bind(MahasiswaBiayaKuliahTargetRepositoryInterface::class, DatabaseMahasiswaBiayaKuliahTargetRepository::class);
        $this->app->bind(MahasiswaSyncSourceGatewayInterface::class, PdoMahasiswaSyncSourceGateway::class);
        $this->app->bind(MahasiswaSyncTargetRepositoryInterface::class, DatabaseMahasiswaSyncTargetRepository::class);
        $this->app->bind(MahasiswaPembayaranSourceReaderInterface::class, PdoMahasiswaPembayaranSourceReader::class);
        $this->app->bind(MahasiswaPembayaranTargetRepositoryInterface::class, DatabaseMahasiswaPembayaranTargetRepository::class);
        $this->app->bind(BeasiswaPenerimaSourceReaderInterface::class, PdoBeasiswaPenerimaSourceReader::class);
        $this->app->bind(BeasiswaPenerimaTargetRepositoryInterface::class, DatabaseBeasiswaPenerimaTargetRepository::class);
        $this->app->bind(TahunAkademikNormalizationRepositoryInterface::class, DatabaseTahunAkademikNormalizationRepository::class);
        $this->registerCommands();
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->app->make(ActorResolverRegistry::class)->register($this->app->make(UsersByRoleResolver::class));
        $this->registerApiMiddlewares();
        $this->registerHealthRoutes();
        $this->registerSlowQueryLogger();
    }

    private function registerApiMiddlewares(): void
    {
        $router = $this->app['router'];

        $router->aliasMiddleware('force.json', ForceJsonResponse::class);
        $router->aliasMiddleware('request.id', RequestIdMiddleware::class);
        $router->aliasMiddleware('security.headers', SecurityHeadersMiddleware::class);
    }

    private function registerHealthRoutes(): void
    {
        Route::middleware(['api'])->get('/health', function () {
            $result = app(HealthCheckService::class)->check();

            return response()->json($result, $result['status'] === 'ok' ? 200 : 503);
        });
    }

    private function registerSlowQueryLogger(): void
    {
        if (! app()->isProduction() && ! app()->environment('staging')) {
            return;
        }

        SlowQueryLogger::register((int) config('core.slow_query_threshold_ms', 500));
    }

    private function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            StartBackgroundStackCommand::class,
            CopyMahasiswaCommand::class,
            CopyMahasiswaBiayaKuliahCommand::class,
            CopyMahasiswaPembayaranCommand::class,
            CopyBeasiswaPenerimaCommand::class,
            NormalizeTahunAkademikIdsCommand::class,
            SyncSystemFeaturesCommand::class,
            CoreLibraryXlsImporterCommand::class,
        ]);
    }
}
