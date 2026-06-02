<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AusenciaResource\Pages;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AusenciaResource extends Resource
{
    protected static ?string $model = Ausencia::class;

    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-clipboard-document-list';
    protected static string|\UnitEnum|null   $navigationGroup = 'Recursos Humanos';
    protected static ?string                 $navigationLabel = 'Ausencias y Licencias';
    protected static ?int                    $navigationSort  = 2;
    protected static ?string                 $modelLabel      = 'Ausencia / Licencia';
    protected static ?string                 $pluralModelLabel = 'Ausencias y Licencias';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([

            /* ── Empleado ─────────────────────────────── */
            Select::make('empleado_id')
                ->label('Empleado')
                ->options(
                    Empleado::where('activo', true)
                        ->orderBy('apellido')
                        ->get()
                        ->mapWithKeys(fn ($e) => [
                            $e->id => "{$e->apellido}, {$e->nombre} (Leg.{$e->legajo})"
                                . ($e->sector ? " · {$e->sector->nombre}" : ''),
                        ])
                )
                ->searchable()
                ->required()
                ->live()
                ->columnSpanFull(),

            /* ── Tipo y Estado ────────────────────────── */
            Select::make('tipo')
                ->label('Tipo de Ausencia / Licencia')
                ->options(Ausencia::tipos())
                ->required()
                ->native(false),

            Select::make('estado')
                ->label('Estado')
                ->options(Ausencia::estados())
                ->default('pendiente')
                ->required()
                ->native(false),

            /* ── Período ──────────────────────────────── */
            DatePicker::make('fecha_inicio')
                ->label('Fecha Inicio')
                ->required()
                ->displayFormat('d/m/Y')
                ->live()
                ->afterStateUpdated(function ($state, $set, $get) {
                    if ($state && $get('fecha_fin')) {
                        $set('dias', Carbon::parse($state)->diffInDays(Carbon::parse($get('fecha_fin'))) + 1);
                    }
                }),

            DatePicker::make('fecha_fin')
                ->label('Fecha Fin')
                ->required()
                ->displayFormat('d/m/Y')
                ->live()
                ->afterStateUpdated(function ($state, $set, $get) {
                    if ($state && $get('fecha_inicio')) {
                        $set('dias', Carbon::parse($get('fecha_inicio'))->diffInDays(Carbon::parse($state)) + 1);
                    }
                })
                ->minDate(fn ($get) => $get('fecha_inicio')),

            TextInput::make('dias')
                ->label('Días (corridos)')
                ->numeric()
                ->minValue(1)
                ->suffix('día(s)')
                ->helperText('Se calcula automáticamente. Puede ajustarse manualmente.'),

            Placeholder::make('aviso_turnos')
                ->label('')
                ->content(function ($get) {
                    $empleadoId  = $get('empleado_id');
                    $fechaInicio = $get('fecha_inicio');
                    $fechaFin    = $get('fecha_fin');

                    if (! $empleadoId || ! $fechaInicio || ! $fechaFin) {
                        return null;
                    }

                    $turnos = ProgramacionTurno::where('empleado_id', $empleadoId)
                        ->whereBetween('fecha', [$fechaInicio, $fechaFin])
                        ->with('turno')
                        ->orderBy('fecha')
                        ->get();

                    if ($turnos->isEmpty()) {
                        return null;
                    }

                    $items = $turnos->map(fn ($pt) =>
                        Carbon::parse($pt->fecha)->format('d/m/Y') .
                        ($pt->turno ? ' — ' . $pt->turno->nombre : '')
                    )->join('<br>');

                    return new \Illuminate\Support\HtmlString(
                        '<div class="rounded-lg border border-warning-300 bg-warning-50 p-3 text-sm text-warning-800 dark:border-warning-600 dark:bg-warning-950 dark:text-warning-300">'
                        . '<p class="font-semibold mb-1">⚠ Este empleado tiene ' . $turnos->count() . ' turno(s) programado(s) en el período seleccionado:</p>'
                        . '<p class="leading-relaxed">' . $items . '</p>'
                        . '</div>'
                    );
                })
                ->columnSpanFull(),

            /* ── Motivo y observaciones ───────────────── */
            Textarea::make('motivo')
                ->label('Motivo / Diagnóstico')
                ->rows(2)
                ->columnSpanFull(),

            Textarea::make('observaciones')
                ->label('Observaciones internas')
                ->rows(2)
                ->columnSpanFull(),

            /* ── Archivos ─────────────────────────────── */
            FileUpload::make('archivos')
                ->label('Documentación adjunta')
                ->helperText('Certificados médicos, justificativos, resoluciones, etc. PDF o imágenes, máx. 10 MB c/u.')
                ->multiple()
                ->disk('public')
                ->directory('ausencias')
                ->acceptedFileTypes([
                    'application/pdf',
                    'image/jpeg',
                    'image/png',
                    'image/jpg',
                    'image/webp',
                ])
                ->maxSize(10240)
                ->downloadable()
                ->openable()
                ->reorderable()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_inicio', 'desc')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('empleado.apellido')
                    ->label('Empleado')
                    ->formatStateUsing(fn ($state, $record) =>
                        "{$record->empleado->apellido}, {$record->empleado->nombre}"
                    )
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('empleado', fn ($q) => $q
                            ->where('apellido', 'ilike', "%{$search}%")
                            ->orWhere('nombre',   'ilike', "%{$search}%")
                        );
                    })
                    ->sortable()
                    ->url(fn ($record) => AusenciaResource::getUrl('view', ['record' => $record]), shouldOpenInNewTab: true),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Ausencia::tipos()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'vacaciones'             => 'success',
                        'licencia_medica'        => 'info',
                        'art'                    => 'danger',
                        'licencia_con_goce'      => 'primary',
                        'licencia_sin_goce'      => 'warning',
                        'ausencia_justificada'   => 'info',
                        'ausencia_injustificada' => 'danger',
                        'permiso'                => 'gray',
                        'duelo'                  => 'gray',
                        'maternidad'             => 'success',
                        'paternidad'             => 'success',
                        'matrimonio'             => 'primary',
                        'examen'                 => 'info',
                        'mudanza'                => 'gray',
                        default                  => 'gray',
                    }),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha_inicio)->locale('es')->isoFormat('dddd')))
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha_fin)->locale('es')->isoFormat('dddd')))
                    ->sortable(),

                TextColumn::make('dias')
                    ->label('Días')
                    ->badge()
                    ->color('gray')
                    ->suffix(' d')
                    ->alignCenter(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aprobado'  => 'success',
                        'rechazado' => 'danger',
                        default     => 'warning',
                    }),

                TextColumn::make('archivos')
                    ->label('Docs.')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) =>
                        is_array($state) && count($state) > 0
                            ? count($state) . ' arch.'
                            : '—'
                    )
                    ->alignCenter(),

                TextColumn::make('user.name')
                    ->label('Registrado por')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(Ausencia::tipos()),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Ausencia::estados()),

                SelectFilter::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => "{$e->apellido}, {$e->nombre}"])
                    )
                    ->searchable(),

                Filter::make('fecha_rango')
                    ->form([
                        DatePicker::make('desde')->label('Desde')->displayFormat('d/m/Y'),
                        DatePicker::make('hasta')->label('Hasta')->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['desde'], fn ($q) => $q->where('fecha_inicio', '>=', $data['desde']))
                            ->when($data['hasta'], fn ($q) => $q->where('fecha_fin',   '<=', $data['hasta']));
                    }),
            ])
            ->filtersFormColumns(3)
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkAction::make('aprobar')
                    ->label('Aprobar seleccionados')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['estado' => 'aprobado'])),

                \Filament\Actions\BulkAction::make('rechazar')
                    ->label('Rechazar seleccionados')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['estado' => 'rechazado'])),

                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAusencias::route('/'),
            'create' => Pages\CreateAusencia::route('/create'),
            'view'   => Pages\ViewAusencia::route('/{record}'),
            'edit'   => Pages\EditAusencia::route('/{record}/edit'),
        ];
    }
}
