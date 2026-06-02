<?php

namespace App\Filament\Pages;

use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Log;

class AuditarFichadasPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null   $navigationGroup = 'Administración';
    protected static ?int                    $navigationSort  = 21;
    protected static ?string                 $title           = 'Auditar Fichadas';
    protected string                         $view            = 'filament.pages.auditar-fichadas';

    public string $fase       = 'seleccion';
    public string $fechaDesde = '';
    public string $fechaHasta = '';
    public array  $preview    = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->fechaDesde = Carbon::now()->startOfMonth()->toDateString();
        $this->fechaHasta = Carbon::now()->toDateString();
    }

    public function verPreview(): void
    {
        $desde = Carbon::parse($this->fechaDesde)->toDateString();
        $hasta = Carbon::parse($this->fechaHasta)->toDateString();

        $progs = ProgramacionTurno::with(['turno', 'empleado.sector'])
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->where('estado', '!=', 'cancelado')
            ->get()
            ->keyBy(fn ($p) => $p->empleado_id . '_' . $p->fecha->toDateString());

        $fichs = Fichada::with('empleado')
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->where('estado_registro', 'activo')
            ->whereNotNull('hora_entrada')
            ->get()
            ->keyBy(fn ($f) => $f->empleado_id . '_' . $f->fecha->toDateString());

        $diasSemana = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $rows = [];

        foreach ($fichs as $key => $fich) {
            $prog = $progs->get($key);
            if (! $prog) continue;

            $fechaStr = $fich->fecha->toDateString();
            $progEnt  = $prog->turno?->hora_entrada;
            $progSal  = $prog->turno?->hora_salida;
            $fichEnt  = $fich->hora_entrada;
            $fichSal  = $fich->hora_salida;

            $tipo = null;

            if (! $progEnt && ! $progSal) {
                $tipo = 'franco';
            } elseif ($progEnt && (
                substr($progEnt, 0, 5) !== substr($fichEnt, 0, 5) ||
                substr($progSal, 0, 5) !== substr($fichSal, 0, 5)
            )) {
                $tipo = 'horario';
            }

            if (! $tipo) continue;

            $rows[] = [
                'fichada_id'  => $fich->id,
                'empleado_id' => $fich->empleado_id,
                'legajo'      => $fich->empleado?->legajo ?? '—',
                'nombre'      => strtoupper($fich->empleado?->apellido ?? '') . ', ' . ($fich->empleado?->nombre ?? ''),
                'sector'      => $prog->empleado?->sector?->nombre ?? '—',
                'fecha'       => $fechaStr,
                'dia'         => $diasSemana[Carbon::parse($fechaStr)->dayOfWeek],
                'tipo'        => $tipo,
                'prog_hrs'    => $progEnt ? substr($progEnt, 0, 5) . '–' . substr($progSal, 0, 5) : 'FRANCO',
                'fich_hrs'    => substr($fichEnt, 0, 5) . '–' . substr($fichSal, 0, 5),
                'prog_entrada' => $progEnt,
                'prog_salida'  => $progSal,
            ];
        }

        usort($rows, fn ($a, $b) => [$a['empleado_id'], $a['fecha']] <=> [$b['empleado_id'], $b['fecha']]);

        $this->preview = $rows;
        $this->fase    = 'preview';
    }

    public function ejecutar(): void
    {
        $desactivadas = 0;
        $corregidas   = 0;
        $errores      = 0;

        foreach ($this->preview as $row) {
            try {
                $fich = Fichada::find($row['fichada_id']);
                if (! $fich) continue;

                if ($row['tipo'] === 'franco') {
                    $fich->update(['estado_registro' => 'inactivo']);
                    $desactivadas++;
                } else {
                    $fich->update([
                        'hora_entrada' => $row['prog_entrada'],
                        'hora_salida'  => $row['prog_salida'],
                    ]);
                    $corregidas++;
                }
            } catch (\Throwable $e) {
                $errores++;
                Log::error('AuditarFichadas error', ['fichada_id' => $row['fichada_id'], 'error' => $e->getMessage()]);
            }
        }

        $msg = "FRANCO desactivadas: {$desactivadas}. Horarios corregidos: {$corregidas}.";
        if ($errores > 0) $msg .= " Errores: {$errores}.";

        Notification::make()->success()->title('Auditoría completada')->body($msg)->send();

        $this->fase    = 'seleccion';
        $this->preview = [];
    }

    public function volver(): void
    {
        $this->fase    = 'seleccion';
        $this->preview = [];
    }

    public function totalFranco(): int  { return collect($this->preview)->where('tipo', 'franco')->count(); }
    public function totalHorario(): int { return collect($this->preview)->where('tipo', 'horario')->count(); }
}
