<?php

namespace App\Filament\Resources\EmpleadoResource\RelationManagers;

use App\Enums\EstadoEntregaIndumentaria;
use App\Models\DevolucionIndumentaria;
use App\Models\Indumentaria;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EntregasIndumentariaRelationManager extends RelationManager
{
    protected static string $relationship = 'entregas';
    protected static ?string $title       = 'Indumentaria Asignada';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_entrega', 'desc')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('indumentaria.nombre')
                    ->label('Artículo')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('indumentaria.condicion')
                    ->label('Condición')
                    ->badge()
                    ->sortable(),
                TextColumn::make('cantidad')
                    ->label('Cant.')
                    ->sortable(),
                TextColumn::make('fecha_entrega')
                    ->label('Fecha')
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
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->description(fn ($record) => $record->fecha_devolucion_esperada ? ucfirst(\Carbon\Carbon::parse($record->fecha_devolucion_esperada)->locale('es')->isoFormat('dddd')) : null)
                    ->placeholder('—'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nueva Entrega')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['entregado_por'] = Auth::id();
                        return $data;
                    })
                    ->form([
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
                            ->nullable(),
                    ]),
            ])
            ->actions([
                Action::make('imprimir_cargo')
                    ->label('Cargo')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn ($record): string =>
                        route('indumentaria.cargo', $record->empleado_id)
                    )
                    ->openUrlInNewTab(),
                Action::make('registrar_devolucion')
                    ->label('Registrar Devolución')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn ($record): bool =>
                        $record->estado === EstadoEntregaIndumentaria::PendienteDevolucion
                    )
                    ->form([
                        TextInput::make('cantidad')
                            ->label('Cantidad devuelta')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->default(fn ($record) => $record->cantidad),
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
                    ->action(function ($record, array $data): void {
                        DevolucionIndumentaria::create([
                            'entrega_id'       => $record->id,
                            'recibido_por'     => Auth::id(),
                            'cantidad'         => $data['cantidad'],
                            'fecha_devolucion' => $data['fecha_devolucion'],
                            'observaciones'    => $data['observaciones'] ?? null,
                        ]);
                    }),
            ]);
    }
}
