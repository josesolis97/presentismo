<?php

namespace App\Filament\Pages;

use App\Enums\EstadoFichada;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use App\Models\Sector;
use Carbon\Carbon;
use Filament\Pages\Page;

class DashboardPresentismoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-presentation-chart-line';
    protected static string|\UnitEnum|null   $navigationGroup = 'Presentismo';
    protected static ?int                    $navigationSort  = 1;
    protected static ?string                 $title           = 'Presentismo Diario';
    protected string                         $view            = 'filament.pages.dashboard-presentismo';

    public string $fecha  = '';
    public string $filtro = 'todos';
    public string $sector = '';

    /** Cache interno del día para no re-calcular en el mismo request */
    private ?array $_datosCache = null;

    // ── tipos posibles ─────────────────────────────────────────
    // presente   → Normal / Extra / FrancoTrab / Feriado / UPSRA*
    // vacaciones → EstadoFichada::Vacaciones o Ausencia.tipo='vacaciones'
    // licencia   → LicSinGoce / ART / ACA / ASA / Licencia / y ausencias justificadas
    // ausente    → Enfermo / Accidente / Suspension / ausencia_injustificada / otro
    // sin_fichar → tiene turno programado pero aún no tiene fichada

    private const SORT_TIPO = [
        'presente'   => 0,
        'vacaciones' => 1,
        'licencia'   => 2,
        'ausente'    => 3,
        'sin_fichar' => 4,
    ];

    private static array $licenciasEstado = [
        'Licencia', 'LicSinGoce', 'ART', 'ACA', 'ASA',
    ];

    private static array $ausenciasTipoLicencia = [
        'licencia_medica', 'licencia_con_goce', 'licencia_sin_goce',
        'art', 'permiso', 'duelo', 'maternidad', 'paternidad',
        'matrimonio', 'examen', 'mudanza', 'ausencia_justificada',
    ];

    public function mount(): void
    {
        $this->fecha = today()->toDateString();
    }

    public function getSectores(): array
    {
        return Sector::orderBy('nombre')->pluck('nombre', 'id')->toArray();
    }

    // ─────────────────────────────────────────────────────────────
    // Datos unificados (con cache por request)
    // ─────────────────────────────────────────────────────────────

    private function calcularDatos(): array
    {
        if ($this->_datosCache !== null) return $this->_datosCache;

        $fecha = Carbon::parse($this->fecha)->toDateString();

        $progs = ProgramacionTurno::where('fecha', $fecha)
            ->where('estado', '!=', 'cancelado')
            ->with(['empleado.sector', 'turno'])
            ->get()
            ->keyBy('empleado_id');

        $fichadas = Fichada::whereDate('fecha', $fecha)
            ->where('estado_registro', 'activo')
            ->with('empleado.sector')
            ->get()
            ->keyBy('empleado_id');

        $ausencias = Ausencia::where('fecha_inicio', '<=', $fecha)
            ->where('fecha_fin', '>=', $fecha)
            ->where(fn ($q) => $q->where('estado', '!=', 'rechazado')->orWhereNull('estado'))
            ->with('empleado.sector')
            ->get()
            ->keyBy('empleado_id');

        $empIds = $progs->keys()
            ->merge($fichadas->keys())
            ->merge($ausencias->keys())
            ->unique();

        $filas = [];

        foreach ($empIds as $empId) {
            $prog    = $progs->get($empId);
            $fichada = $fichadas->get($empId);
            $aus     = $ausencias->get($empId);

            $emp = $prog?->empleado ?? $fichada?->empleado ?? $aus?->empleado;
            if (! $emp) continue;

            // Filtro de sector
            if ($this->sector && (string) $emp->sectorId !== (string) $this->sector) continue;

            [$tipo, $subtipo] = $this->resolverTipo($fichada, $aus);

            $filas[] = [
                'empleado_id'  => $empId,
                'legajo'       => $emp->legajo,
                'apellido'     => $emp->apellido,
                'nombre'       => $emp->nombre,
                'sector'       => $emp->sector?->nombre ?? '—',
                'turno'        => $prog?->turno?->nombre ?? '—',
                'hora_entrada' => $prog?->turno?->hora_entrada ? substr($prog->turno->hora_entrada, 0, 5) : null,
                'hora_salida'  => $prog?->turno?->hora_salida  ? substr($prog->turno->hora_salida,  0, 5) : null,
                'tipo'         => $tipo,
                'subtipo'      => $subtipo,
                'tardanza'     => $fichada?->minutos_tardanza ?? 0,
                'justificado'  => $fichada?->justificado ?? false,
                'observacion'  => $fichada?->observacion ?? $aus?->motivo ?? '',
            ];
        }

        // Ordenar: por grupo de tipo, luego por apellido
        usort($filas, function ($a, $b) {
            $sa = self::SORT_TIPO[$a['tipo']] ?? 9;
            $sb = self::SORT_TIPO[$b['tipo']] ?? 9;
            return $sa !== $sb ? $sa <=> $sb : strcmp($a['apellido'], $b['apellido']);
        });

        $this->_datosCache = $filas;
        return $filas;
    }

    /**
     * Determina el tipo visual y el subtipo (label) de un empleado en el día.
     * Retorna [$tipo, $subtipo]
     */
    private function resolverTipo(?Fichada $fichada, ?Ausencia $aus): array
    {
        if ($fichada) {
            $estadoEnum = $fichada->estado instanceof EstadoFichada
                ? $fichada->estado
                : EstadoFichada::tryFrom($fichada->estado);

            if ($estadoEnum?->esPresencia()) {
                return ['presente', $estadoEnum->getLabel()];
            }

            if ($estadoEnum === EstadoFichada::Vacaciones) {
                return ['vacaciones', 'Vacaciones'];
            }

            $licenciasValues = array_map(
                fn ($name) => EstadoFichada::tryFrom($name)?->value ?? $name,
                ['Licencia', 'LicSinGoce', 'ART', 'ACA', 'ASA']
            );
            // Los valores reales del enum
            $licenciasValues = [
                EstadoFichada::Licencia->value,
                EstadoFichada::LicSinGoce->value,
                EstadoFichada::ART->value,
                EstadoFichada::ACA->value,
                EstadoFichada::ASA->value,
            ];

            if ($estadoEnum && in_array($estadoEnum->value, $licenciasValues)) {
                return ['licencia', $estadoEnum->getLabel()];
            }

            // Resto: Enfermo, Accidente, Suspension
            return ['ausente', $estadoEnum?->getLabel() ?? (string) $fichada->estado];
        }

        if ($aus) {
            $label = Ausencia::tipos()[$aus->tipo] ?? $aus->tipo;

            if ($aus->tipo === 'vacaciones') {
                return ['vacaciones', $label];
            }

            if (in_array($aus->tipo, self::$ausenciasTipoLicencia)) {
                return ['licencia', $label];
            }

            return ['ausente', $label];
        }

        return ['sin_fichar', 'Sin fichar'];
    }

    // ─────────────────────────────────────────────────────────────
    // Estadísticas del día (basadas en calcularDatos para coherencia)
    // ─────────────────────────────────────────────────────────────

    public function getEstadisticas(): array
    {
        $todos = $this->calcularDatos();

        $contar = fn ($tipo) => count(array_filter($todos, fn ($f) => $f['tipo'] === $tipo));

        $presentes   = $contar('presente');
        $vacaciones  = $contar('vacaciones');
        $licencias   = $contar('licencia');
        $ausentes    = $contar('ausente');
        $sinFichar   = $contar('sin_fichar');
        $conTardanza = count(array_filter($todos, fn ($f) => $f['tardanza'] > 0));

        $totalActivos = Empleado::where('activo', true)->count();
        $porcentaje   = $totalActivos > 0
            ? round($presentes / $totalActivos * 100, 1)
            : 0;

        return compact(
            'totalActivos', 'presentes', 'vacaciones', 'licencias',
            'ausentes', 'sinFichar', 'conTardanza', 'porcentaje'
        );
    }

    // ─────────────────────────────────────────────────────────────
    // Datos filtrados para la tabla
    // ─────────────────────────────────────────────────────────────

    public function getDatos(): array
    {
        $todos = $this->calcularDatos();

        if ($this->filtro === 'todos') return $todos;

        return array_values(array_filter($todos, fn ($f) => $f['tipo'] === $this->filtro));
    }
}
