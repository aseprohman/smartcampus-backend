<?php

namespace App\Core\Infrastructure\Providers;

use App\Core\Application\Commands\AddLabelToEloquentCommand;
use App\Core\Application\Commands\CleanModuleCommand;
use App\Core\Application\Commands\CleanModuleRulesCommand;
use App\Core\Application\Commands\CountEloquentModelsCommand;
use App\Core\Application\Commands\FindModuleTableCommand;
use App\Core\Application\Commands\FreshModuleCrudScaffoldCommand;
use App\Core\Application\Commands\GenerateModuleCrudScaffoldCommand;
use App\Core\Application\Commands\GenerateModuleCrudScaffoldV2Command;
use App\Core\Application\Commands\GenerateModuleCrudScaffoldV3Command;
use App\Core\Application\Commands\GenerateModuleCrudScaffoldV4Command;
use App\Core\Application\Commands\GenerateModuleDatabaseObjectMigrationsCommand;
use App\Core\Application\Commands\GenerateModuleEloquentCommand;
use App\Core\Application\Commands\GenerateModuleEloquentV4Command;
use App\Core\Application\Commands\GenerateModuleMigrationV4Command;
use App\Core\Application\Commands\GenerateModuleReadModelCommand;
use App\Core\Application\Commands\GenerateModuleStatusActionScaffoldCommand;
use App\Core\Application\Commands\ListModuleDatabaseObjectsCommand;
use App\Core\Application\Commands\PatchModuleEloquentFillableCommand;
use App\Core\Application\Commands\PatchModuleFormRequestValidationCommand;
use App\Core\Application\Commands\RegenerateModuleEloquentV4Command;
use App\Core\Application\Commands\ResetModuleCrudScaffoldCommand;
use App\Core\Application\Commands\ResetModuleFeaturesCommand;
use App\Core\Application\Support\Scaffolding\ModuleDirectoryBackupArchiverInterface;
use App\Core\Application\Support\Scaffolding\ZipModuleDirectoryBackupArchiver;
use Illuminate\Support\ServiceProvider;

final class CoreDevToolsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleDirectoryBackupArchiverInterface::class, ZipModuleDirectoryBackupArchiver::class);
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            AddLabelToEloquentCommand::class,
            GenerateModuleCrudScaffoldCommand::class,
            GenerateModuleCrudScaffoldV2Command::class,
            GenerateModuleCrudScaffoldV3Command::class,
            GenerateModuleCrudScaffoldV4Command::class,
            GenerateModuleReadModelCommand::class,
            GenerateModuleMigrationV4Command::class,
            GenerateModuleStatusActionScaffoldCommand::class,
            GenerateModuleEloquentCommand::class,
            GenerateModuleEloquentV4Command::class,
            RegenerateModuleEloquentV4Command::class,
            CountEloquentModelsCommand::class,
            FindModuleTableCommand::class,
            CleanModuleCommand::class,
            CleanModuleRulesCommand::class,
            ListModuleDatabaseObjectsCommand::class,
            GenerateModuleDatabaseObjectMigrationsCommand::class,
            ResetModuleCrudScaffoldCommand::class,
            ResetModuleFeaturesCommand::class,
            FreshModuleCrudScaffoldCommand::class,
            PatchModuleEloquentFillableCommand::class,
            PatchModuleFormRequestValidationCommand::class,
        ]);
    }
}
