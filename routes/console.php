<?php

use App\Modules\EOffice\Application\Jobs\SyncEofficeMailboxJob;
use App\Modules\EOffice\Infrastructure\Eloquent\Inbound\EofficeMailboxes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('iam:cleanup-expired-oauth-tokens')
    ->dailyAt('01:05')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('iam:cleanup-expired-mfa-challenges')
    ->dailyAt('01:10')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('iam:cleanup-expired-password-reset-tokens')
    ->dailyAt('01:15')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('iam:routes:sync')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('iam:archive-old-logs')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('shared:documents:parse')
    ->everyTenMinutes()
    ->when(static fn (): bool => (bool) config('documents.parser.enabled'))
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/schedule-documents-parse.log'));

Schedule::command('chat:cleanup-pending-attachments')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('chat:expire-support-sessions')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('chat:reconcile-conversation-projections --limit=5000')
    ->hourlyAt(20)
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('feeder:cleanup-sync-runs')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('library:memberships:expire')
    ->dailyAt('00:20')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('library:reservations:expire')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('library:fines:publish-outstanding --limit=500')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::call(static function (): void {
    EofficeMailboxes::query()->where('is_active', true)->pluck('id')
        ->each(static fn ($mailboxId) => SyncEofficeMailboxJob::dispatch((int) $mailboxId));
})->name('eoffice:mailboxes:dispatch')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();
