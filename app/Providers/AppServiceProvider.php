<?php

namespace App\Providers;

use App\Models\Audit;
use App\Models\Besoin;
use App\Models\Evidence;
use App\Models\Observation;
use App\Models\RapportAudit;
use App\Models\Validation;
use App\Policies\AuditPolicy;
use App\Policies\BesoinPolicy;
use App\Policies\EvidencePolicy;
use App\Policies\ObservationPolicy;
use App\Policies\RapportAuditPolicy;
use App\Policies\ValidationPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Observers\ObservationObserver;
use SocialiteProviders\Manager\SocialiteWasCalled;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Mapping des modèles vers leurs policies.
     */
    protected array $policies = [
        Audit::class        => AuditPolicy::class,
        Besoin::class       => BesoinPolicy::class,
        Evidence::class     => EvidencePolicy::class,
        Observation::class  => ObservationPolicy::class,
        RapportAudit::class => RapportAuditPolicy::class,
        Validation::class   => ValidationPolicy::class,
    ];

    public function register(): void
    {
        //
    }

public function boot(): void
{
    Vite::prefetch(concurrency: 3);

    // Enregistrement des policies
    foreach ($this->policies as $model => $policy) {
        Gate::policy($model, $policy);
    }

    // Enregistrement des observers
    Observation::observe(ObservationObserver::class);

    // Enregistrement du provider Microsoft Azure pour Socialite
    Event::listen(SocialiteWasCalled::class, \SocialiteProviders\Azure\AzureExtendSocialite::class);

    // Bypass admin
    Gate::before(function ($user, $ability) {
        if ($user->hasRole('admin_it')) {
            return true;
        }
        return null;
    });
}
}