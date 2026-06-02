<?php

namespace App\Filament\Resources;

use App\Enums\EstadoFichada;
use App\Exports\FichadasExport;
use App\Filament\Actions\CorregirFichadaAction;
use App\Filament\Resources\FichadaResource\Pages;
use App\Models\CierreMensual;
use App\Models\Empleado;
use App\Models\Fichada;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class FichadaResource extends Resource
{
    protected static ?string $model = Fichada::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-clipboard-document-check';
    protected static string|\UnitEnum|null  $navigationGroup = 'Presentismo';
    protected static ?string $navigationLabel  = 'Registro de Asistencia';
    protected static ?string $modelLabel       = 'Fichada';
    protected static ?string $pluralModelLabel = 'Fichadas';
    protected static ?int    $navigationSort   = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de Asistencia')->columns(2)->schema([
                Select::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => strtoupper($e->apellido) . ', ' . $e->nombre])
                    )
                    ->searchable()
                    ->required(),
                DatePicker::make('fecha')
                    ->label('Fecha')
                    ->displayFormat('d/m/Y')
                    ->default(today())
                    ->required(),
                TimePicker::make('hora_entrada')
                    ->label('Hora de Entrada')
                    ->seconds(false)
                    ->nullable(),
                TimePicker::make('hora_salida')
                    ->label('Hora de Salida')
                    ->seconds(false)
                    ->nullable(),
                Select::make('estado')
                    ->label('Horario / Estado')
                    ->options(EstadoFichada::class)
                    ->default(EstadoFichada::Normal)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if (! in_array($state, [EstadoFichada::Extra->value, EstadoFichada::FrancoTrab->value])) {
                            $set('minutos_tardanza', 0);
                        }
                    }),
                TextInput::make('minutos_tardanza')
                    ->label('Minutos de Tardanza')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->suffix('min'),
                Toggle::make('justificado')
                    ->label('Justificado')
                    ->default(false)
                    ->inline(false),
                Textarea::make('observacion')
                    ->label('Observación')
                    ->rows(3)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha', 'desc')
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha)->locale('es')->isoFormat('dddd')))
                    ->sortable(),
                TextColumn::make('empleado.apellido')
                    ->label('Apellido')
                    ->sortable()
                    ->searchable()
                    ->formatStateUsing(fn ($state) => strtoupper($state)),
                TextColumn::make('empleado.nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('empleado.sector.nombre')
                    ->label('Sector')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('hora_entrada')
                    ->label('Entrada')
                    ->sortable(),
                TextColumn::make('hora_salida')
                    ->label('Salida')
                    ->sortable(),
                TextColumn::make('minutos_tardanza')
                    ->label('Tardanza')
                    ->suffix(' min')
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->sortable(),
                IconColumn::make('justificado')
                    ->label('Justif.')
                    ->boolean(),
                TextColumn::make('observacion')
                    ->label('Observación')
                    ->limit(30)
                    ->tooltip(fn ($state) => $state)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('fecha')
                    ->form([
                        DatePicker::make('desde')
                            ->label('Desde')
                            ->displayFormat('d/m/Y')
                            ->default(today()->startOfMonth()),
                        DatePicker::make('hasta')
                            ->label('Hasta')
                            ->displayFormat('d/m/Y')
                            ->default(today()),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['desde'], fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
                            ->when($data['hasta'], fn ($q, $v) => $q->whereDate('fecha', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['desde'] ?? null) {
                            $indicators[] = 'Desde: ' . \Carbon\Carbon::parse($data['desde'])->format('d/m/Y');
                        }
                        if ($data['hasta'] ?? null) {
                            $indicators[] = 'Hasta: ' . \Carbon\Carbon::parse($data['hasta'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(
                        collect(EstadoFichada::cases())
                            ->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])
                            ->toArray()
                    ),

                Filter::make('con_tardanza')
                    ->label('Con Tardanza')
                    ->query(fn (Builder $query) => $query->where('minutos_tardanza', '>', 0)),

                Filter::make('ausencias')
                    ->label('Ausencias sin justificar')
                    ->query(fn (Builder $query) => $query->where('justificado', false)
                        ->whereIn('estado', [
                            EstadoFichada::Enfermo->value,
                            EstadoFichada::Accidente->value,
                            EstadoFichada::Suspension->value,
                        ])),
            ])
            ->filtersFormColumns(3)
            ->headerActions([
                Action::make('exportar')
                    ->label('Exportar Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function () {
                        return (new FichadasExport)->download(
                            'fichadas_' . now()->format('Ymd_His') . '.xlsx'
                        );
                    }),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->where('estado_registro', 'activo'))
            ->actions([
                CorregirFichadaAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('¿Confirma la eliminación? Esta acción no se puede deshacer. Para mantener trazabilidad, use "Corregir" en su lugar.')
                    ->color('danger')
                    ->before(function (Fichada $record, \Filament\Actions\DeleteAction $action) {
                        if (CierreMensual::esCerrado($record->fecha)) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Mes cerrado')
                                ->body('No se puede eliminar una fichada de un mes ya cerrado.')
                                ->persistent()
                                ->send();
                            $action->cancel();
                        }
                    }),
            ])
            ->bulkActions([
                DeleteBulkAction::make()
                    ->before(function (\Illuminate\Support\Collection $records, \Filament\Actions\DeleteBulkAction $action) {
                        foreach ($records as $record) {
                            if (CierreMensual::esCerrado($record->fecha)) {
                                \Filament\Notifications\Notification::make()
                                    ->danger()
                                    ->title('Mes cerrado')
                                    ->body("No se puede eliminar la fichada de {$record->fecha?->format('d/m/Y')}: el mes está cerrado.")
                                    ->persistent()
                                    ->send();
                                $action->cancel();
                                return;
                            }
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListFichadas::route('/'),
            'create' => Pages\CreateFichada::route('/create'),
            'edit'   => Pages\EditFichada::route('/{record}/edit'),
        ];
    }
}
