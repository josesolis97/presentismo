<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProgramacionTurnoResource\Pages;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProgramacionTurnoResource extends Resource
{
    protected static ?string $model = ProgramacionTurno::class;

    protected static string|\BackedEnum|null $navigationIcon   = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null   $navigationGroup  = 'Turnos';
    protected static ?int                    $navigationSort   = 4;
    protected static ?string                 $modelLabel       = 'Programación';
    protected static ?string                 $pluralModelLabel = 'Programaciones';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('empleado_id')
                ->label('Empleado')
                ->options(
                    Empleado::where('activo', true)
                        ->orderBy('apellido')
                        ->get()
                        ->mapWithKeys(fn ($e) => [$e->id => "{$e->apellido}, {$e->nombre}"])
                )
                ->searchable()
                ->required(),

            Select::make('turno_id')
                ->label('Turno')
                ->options(Turno::orderBy('nombre')->pluck('nombre', 'id'))
                ->searchable()
                ->required(),

            Select::make('objetivo_id')
                ->label('Objetivo')
                ->options(Objetivo::orderBy('nombre')->pluck('nombre', 'id'))
                ->searchable()
                ->nullable()
                ->placeholder('Sin objetivo'),

            DatePicker::make('fecha')
                ->label('Fecha')
                ->required()
                ->displayFormat('d/m/Y')
                ->rules([
                    fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                        $empleadoId = $get('empleado_id');
                        if (! $empleadoId || ! $value) return;

                        $ausencia = Ausencia::where('empleado_id', $empleadoId)
                            ->where('estado', 'aprobado')
                            ->where('fecha_inicio', '<=', $value)
                            ->where('fecha_fin',    '>=', $value)
                            ->first();

                        if ($ausencia) {
                            $fail("El empleado tiene una {$ausencia->tipoLabel} aprobada en esta fecha.");
                        }
                    },
                ]),

            Select::make('estado')
                ->label('Estado')
                ->options([
                    'programado' => 'Programado',
                    'aplicado'   => 'Aplicado',
                    'cancelado'  => 'Cancelado',
                ])
                ->default('programado')
                ->required(),

            Textarea::make('observacion')
                ->label('Observación')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['empleado', 'turno', 'objetivo', 'user']))
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha)->locale('es')->isoFormat('dddd')))
                    ->sortable(),

                TextColumn::make('empleado.apellido')
                    ->label('Empleado')
                    ->formatStateUsing(fn ($state, $record) => "{$record->empleado->apellido}, {$record->empleado->nombre}")
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('empleado', fn ($q) => $q
                            ->where('apellido', 'ilike', "%{$search}%")
                            ->orWhere('nombre', 'ilike', "%{$search}%")
                        );
                    }),

                TextColumn::make('turno.nombre')
                    ->label('Turno')
                    ->badge()
                    ->color(fn ($record) => $record->turno?->color ? 'gray' : 'primary'),

                TextColumn::make('objetivo.nombre')
                    ->label('Objetivo')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'programado' => 'info',
                        'aplicado'   => 'success',
                        'cancelado'  => 'danger',
                        default      => 'gray',
                    }),

                TextColumn::make('user.name')
                    ->label('Asignado por')
                    ->placeholder('—'),

                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => "{$e->apellido}, {$e->nombre}"])
                    )
                    ->searchable(),

                SelectFilter::make('turno_id')
                    ->label('Turno')
                    ->options(Turno::orderBy('nombre')->pluck('nombre', 'id')),

                SelectFilter::make('objetivo_id')
                    ->label('Objetivo')
                    ->options(Objetivo::orderBy('nombre')->pluck('nombre', 'id')),

                SelectFilter::make('estado')
                    ->options([
                        'programado' => 'Programado',
                        'aplicado'   => 'Aplicado',
                        'cancelado'  => 'Cancelado',
                    ]),

                Filter::make('periodo')
                    ->label('Período')
                    ->form([
                        DatePicker::make('desde')
                            ->label('Desde')
                            ->displayFormat('d/m/Y')
                            ->default(fn () => Carbon::now()->subMonth()->startOfMonth()),
                        DatePicker::make('hasta')
                            ->label('Hasta')
                            ->displayFormat('d/m/Y')
                            ->default(fn () => Carbon::now()->endOfMonth()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['desde'] ?? null, fn ($q) => $q->whereDate('fecha', '>=', $data['desde']))
                            ->when($data['hasta'] ?? null, fn ($q) => $q->whereDate('fecha', '<=', $data['hasta']));
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (! ($data['desde'] ?? null) && ! ($data['hasta'] ?? null)) return null;
                        $desde = $data['desde'] ? Carbon::parse($data['desde'])->format('d/m/Y') : '...';
                        $hasta = $data['hasta'] ? Carbon::parse($data['hasta'])->format('d/m/Y') : '...';
                        return "Período: {$desde} → {$hasta}";
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->actions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                BulkAction::make('cancelar')
                    ->label('Cancelar seleccionados')
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['estado' => 'cancelado'])),

                DeleteBulkAction::make()
                    ->label('Eliminar seleccionados'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProgramacionTurnos::route('/'),
            'create' => Pages\CreateProgramacionTurno::route('/create'),
            'edit'   => Pages\EditProgramacionTurno::route('/{record}/edit'),
        ];
    }
}
