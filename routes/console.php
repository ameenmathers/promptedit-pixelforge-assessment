<?php

use App\Jobs\ReconcileGeneration;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('studio:reconcile', function () {
    Generation::whereIn('status', ['submitting', 'queued', 'processing'])->where('recovery_attempts', '<', 20)->where('updated_at', '<', now()->subSeconds(45))->limit(40)->get()
        ->each(fn ($g) => ReconcileGeneration::dispatch($g->id));
    $this->info('Recovery checks queued.');
})->purpose('Recover pending generations after missed webhooks or uncertain submissions.');
Schedule::command('studio:reconcile')->everyMinute()->withoutOverlapping();

Artisan::command('studio:admin {email}', function () {
    $user = User::where('email', $this->argument('email'))->firstOrFail();
    $user->forceFill(['is_admin' => true])->save();
    $this->info('Administrator access assigned to the selected account.');
})->purpose('Grant access to the private spend report.');
