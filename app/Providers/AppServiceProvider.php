<?php

namespace App\Providers;

use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\EntregaIndumentaria;
use App\Models\Fichada;
use App\Models\Indumentaria;
use App\Models\User;
use App\Models\Feriado;
use App\Models\ProgramacionTurno;
use App\Observers\DevolucionIndumentariaObserver;
use App\Observers\EntregaIndumentariaObserver;
use App\Observers\FeriadoObserver;
use App\Observers\FichadaObserver;
use App\Observers\ProgramacionTurnoObserver;
use App\Policies\AusenciaPolicy;
use App\Policies\EmpleadoPolicy;
use App\Policies\EntregaIndumentariaPolicy;
use App\Policies\FichadaPolicy;
use App\Policies\IndumentariaPolicy;
use App\Policies\UserPolicy;
use App\Models\DevolucionIndumentaria;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString(
                '<link rel="stylesheet" href="' . Vite::asset('resources/css/filament/app.css') . '" data-navigate-track>'
            ),
        );

        Fichada::observe(FichadaObserver::class);
        Feriado::observe(FeriadoObserver::class);
        ProgramacionTurno::observe(ProgramacionTurnoObserver::class);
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
