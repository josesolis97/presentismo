<?php

namespace App\Providers;

use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\EntregaIndumentaria;
use App\Models\Fichada;
use App\Models\Indumentaria;
use App\Models\User;
use App\Observers\DevolucionIndumentariaObserver;
use App\Observers\EntregaIndumentariaObserver;
use App\Observers\FichadaObserver;
use App\Policies\AusenciaPolicy;
use App\Policies\EmpleadoPolicy;
use App\Policies\EntregaIndumentariaPolicy;
use App\Policies\FichadaPolicy;
use App\Policies\IndumentariaPolicy;
use App\Policies\UserPolicy;
use App\Models\DevolucionIndumentaria;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Fichada::observe(FichadaObserver::class);
        EntregaIndumentaria::observe(EntregaIndumentariaObserver::class);
        DevolucionIndumentaria::observe(DevolucionIndumentariaObserver::class);

        Gate::policy(Empleado::class, EmpleadoPolicy::class);
        Gate::policy(Fichada::class, FichadaPolicy::class);
        Gate::policy(Ausencia::class, AusenciaPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Indumentaria::class, IndumentariaPolicy::class);
        Gate::policy(EntregaIndumentaria::class, EntregaIndumentariaPolicy::class);
    }
}
