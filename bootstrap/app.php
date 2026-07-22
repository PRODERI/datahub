<?php

use App\Http\Middleware\AuthenticateApiClient;
use App\Http\Middleware\AuthenticatePurchaseWebhook;
use App\Http\Middleware\EnsureBelongsToCompany;
use App\Http\Middleware\EnsureIsSuperAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Jobs\RunEmailCampaignJob;
use App\Models\EmailCampaign;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'company.access' => EnsureBelongsToCompany::class,
            'auth.api_client' => AuthenticateApiClient::class,
            'auth.purchases_webhook' => AuthenticatePurchaseWebhook::class,
            'superadmin' => EnsureIsSuperAdmin::class,
        ]);

        $middleware->append(SecurityHeaders::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Programación dinámica leída de BD en cada tick de schedule:run
        // (requiere el cron estándar `* * * * * php artisan schedule:run`
        // en el servidor — no existía ningún scheduler antes de esto).
        // El ->name() no es opcional: sin él, el mutex de
        // withoutOverlapping() se calcula por nombre de clase del Job, y
        // dos campañas con el mismo cron se bloquearían entre sí.
        //
        // Guard con Schema::hasTable(): este callback se evalúa en CADA
        // comando de artisan (no solo schedule:run/list), incluyendo
        // `migrate` antes de que la tabla exista la primera vez — sin
        // esto, `php artisan migrate` en una BD nueva falla.
        if (! Schema::hasTable('email_campaigns')) {
            return;
        }

        EmailCampaign::query()->where('is_active', true)->each(function (EmailCampaign $campaign) use ($schedule): void {
            $schedule->job(new RunEmailCampaignJob($campaign))
                ->cron($campaign->toCronExpression())
                ->name("email-campaign-{$campaign->id}")
                ->withoutOverlapping();
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
