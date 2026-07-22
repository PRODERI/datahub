<?php

namespace App\Providers;

use App\Jobs\SendCampaignEmailJob;
use App\Models\ApiClient;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileImport;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use App\Policies\CatalogPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\EmailCampaignPolicy;
use App\Policies\ProfileMergeCandidatePolicy;
use App\Policies\ProfilePolicy;
use Carbon\CarbonImmutable;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePolicies();
        $this->configureRateLimiting();
        $this->configureFilamentColors();
    }

    /**
     * Colores del sistema de diseño (docs/05-design-system.md) para los
     * componentes standalone de Filament (Form/Table/Actions) — sin Panel
     * Builder, este registro va aquí en vez de un Panel provider.
     */
    protected function configureFilamentColors(): void
    {
        FilamentColor::register([
            'primary' => Color::hex('#1B3A5C'),
            'accent' => Color::hex('#C08A2E'),
        ]);
    }

    /**
     * Throttle por api_client, no por IP — varios formularios pueden
     * compartir servidor de origen. Resuelve el ApiClient por su propia
     * cuenta (no depende de que 'auth.api_client' haya corrido antes) para
     * poder usar rate_limit_per_minute configurado por cliente.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api-client', function (Request $request) {
            $apiClient = $request->bearerToken()
                ? ApiClient::findByPlainKey($request->bearerToken())
                : null;

            if (! $apiClient) {
                return Limit::perMinute(60)->by($request->ip());
            }

            return Limit::perMinute($apiClient->rate_limit_per_minute)->by($apiClient->id);
        });

        // Throttle por company_id (no por api_client: este webhook no usa
        // Bearer token), configurable por empresa vía
        // purchases_webhook_rate_limit_per_minute.
        RateLimiter::for('purchases-webhook', function (Request $request) {
            $companyId = $request->route('company_id');
            $company = is_string($companyId) ? Company::find($companyId) : null;

            if (! $company) {
                return Limit::perMinute(60)->by(is_string($companyId) ? $companyId : $request->ip());
            }

            return Limit::perMinute($company->purchases_webhook_rate_limit_per_minute)->by($company->id);
        });

        // Throttle del envío de correos de campañas — sin esto, una
        // campaña con miles de perfiles se despacharía toda de golpe y el
        // proveedor SMTP (Mailjet) podría detectarlo como envío anómalo y
        // limitar o suspender la cuenta. Configurable por empresa vía
        // email_campaigns_rate_limit_per_minute (Configuración).
        RateLimiter::for('email-campaign-send', function (SendCampaignEmailJob $job) {
            $company = Company::find($job->run->campaign->company_id);

            return Limit::perMinute($company?->email_campaigns_rate_limit_per_minute ?? 30)->by($job->run->campaign->company_id);
        });
    }

    /**
     * Registra las Policies del dominio de negocio.
     */
    protected function configurePolicies(): void
    {
        Gate::policy(Profile::class, ProfilePolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(ProfileMergeCandidate::class, ProfileMergeCandidatePolicy::class);

        foreach ([LeadSource::class, BusinessLine::class, Product::class, ProfileStatus::class, Form::class, ApiClient::class, ProfileImport::class] as $catalogModel) {
            Gate::policy($catalogModel, CatalogPolicy::class);
        }

        Gate::policy(EmailTemplate::class, EmailCampaignPolicy::class);
        Gate::policy(EmailCampaign::class, EmailCampaignPolicy::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
