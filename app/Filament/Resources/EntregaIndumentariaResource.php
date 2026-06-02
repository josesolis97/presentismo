<?php

namespace App\Filament\Resources;

use App\Enums\EstadoEntregaIndumentaria;
use App\Filament\Resources\EntregaIndumentariaResource\Pages;
use App\Models\DevolucionIndumentaria;
use App\Models\EntregaIndumentaria;
use App\Models\Empleado;
use App\Models\Indumentaria;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EntregaIndumentariaResource extends Resource
{
    protected static ?string $model = EntregaIndumentaria::class;

    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-arrow-down-tray';
    protected static string|\UnitEnum|null   $navigationGroup = 'Indumentaria';
    protected static ?string $navigationLabel  = 'Entregas';
    protected static ?string $modelLabel       = 'Entrega';
    protected static ?string $pluralModelLabel = 'Entregas de Indumentaria';
    protected static ?int    $navigationSort   = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Entrega')->columns(2)->schema([
                Select::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => $e->apellido . ', ' . $e->nombre . ' (Leg. ' . $e->legajo . ')'])
                    )
                    ->searchable()
                    ->required(),
                Select::make('indumentaria_id')
                    ->label('Artículo')
                    ->options(
                        Indumentaria::where('activo', true)
                            ->orderBy('nombre')
                            ->get()
                            ->mapWithKeys(fn ($i) => [$i->id => $i->nombre_completo . ' [' . $i->condicion->getLabel() . '] — Stock: ' . $i->stock_actual])
                    )
                    ->searchable()
                    ->required(),
                TextInput::make('cantidad')
                    ->label('Cantidad')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->default(1),
                DatePicker::make('fecha_entrega')
                    ->label('Fecha de Entrega')
                    ->displayFormat('d/m/Y')
                    ->required()
                    ->default(now()),
                Toggle::make('con_devolucion')
                    ->label('Requiere Devolución')
                    ->helperText('Activar si el empleado debe devolver el artículo')
                    ->live()
                    ->inline(false),
                DatePicker::make('fecha_devolucion_esperada')
                    ->label('Fecha Esperada de Devolución')
                    ->displayFormat('d/m/Y')
                    ->visible(fn ($get) => $get('con_devolucion'))
                    ->nullable(),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(2)
                    ->columnSpanFull()
                    ->nullable(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('empleado.apellido')
                    ->label('Empleado')
                    ->formatStateUsing(fn ($state, EntregaIndumentaria $record) =>
                        strtoupper($record->empleado->apellido) . ', ' . $record->empleado->nombre
                    )
                    ->searchable()
                    ->sortable(),
                TextColumn::make('indumentaria.nombre')
                    ->label('Artículo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('indumentaria.condicion')
                    ->label('Condición')
                    ->badge()
                    ->sortable(),
                TextColumn::make('cantidad')
                    ->label('Cant.')
                    ->sortable(),
                TextColumn::make('fecha_entrega')
                    ->label('Fecha Entrega')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha_entrega)->locale('es')->isoFormat('dddd')))
                    ->sortable(),
                IconColumn::make('con_devolucion')
                    ->label('Dev.')
                    ->boolean()
                    ->trueIcon('heroicon-o-arrow-uturn-left')
                    ->falseIcon('heroicon-o-gift')
                    ->trueColor('warning')
                    ->falseColor('gray'),
                TextColumn::make('fecha_devolucion_esperada')
                    ->label('Vence Dev.')
                    ->date('d/m/Y')
                    ->description(fn ($record) => $record->fecha_devolucion_esperada ? ucfirst(\Carbon\Carbon::parse($record->fecha_devolucion_esperada)->locale('es')->isoFormat('dddd')) : null)
                    ->placeholder('—')
                    ->color(fn (EntregaIndumentaria $record): string =>
                        $record->fecha_devolucion_esperada && $record->fecha_devolucion_esperada->isPast()
                        && $record->estado === EstadoEntregaIndumentaria::PendienteDevolucion
                            ? 'danger' : 'gray'
                    ),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
                TextColumn::make('entregadoPor.name')
                    ->label('Entregó')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(EstadoEntregaIndumentaria::class),
                SelectFilter::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => $e->apellido . ', ' . $e->nombre])
                    )
                    ->searchable(),
                SelectFilter::make('indumentaria_id')
                    ->label('Artículo')
                    ->options(Indumentaria::orderBy('nombre')->pluck('nombre', 'id'))
                    ->searchable(),
            ])
            ->filtersFormColumns(3)
            ->actions([
                Action::make('imprimir_cargo')
                    ->label('Cargo')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn (EntregaIndumentaria $record): string =>
                        route('indumentaria.cargo', $record->empleado_id)
                    )
                    ->openUrlInNewTab(),
                Action::make('registrar_devolucion')
                    ->label('Registrar Devolución')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn (EntregaIndumentaria $record): bool =>
                        $record->estado === EstadoEntregaIndumentaria::PendienteDevolucion
                    )
                    ->form([
                        TextInput::make('cantidad')
                            ->label('Cantidad devuelta')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->default(fn (EntregaIndumentaria $record) => $record->cantidad),
                        DatePicker::make('fecha_devolucion')
                            ->label('Fecha de Devolución')
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->default(now()),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(2)
                            ->nullable(),
                    ])
                    ->action(function (EntregaIndumentaria $record, array $data): void {
                        DevolucionIndumentaria::create([
                            'entrega_id'       => $record->id,
                            'recibido_por'     => Auth::id(),
                            'cantidad'         => $data['cantidad'],
                            'fecha_devolucion' => $data['fecha_devolucion'],
                            'observaciones'    => $data['observaciones'] ?? null,
                        ]);
                    })
                    ->successNotificationTitle('Devolución registrada correctamente'),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListEntregasIndumentaria::route('/'),
            'create' => Pages\CreateEntregaIndumentaria::route('/create'),
            'edit'   => Pages\EditEntregaIndumentaria::route('/{record}/edit'),
        ];
    }
}
