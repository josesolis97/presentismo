<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TurnoResource\Pages;
use App\Models\Turno;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TurnoResource extends Resource
{
    protected static ?string $model = Turno::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-clock';
    protected static string|\UnitEnum|null  $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Turnos';
    protected static ?string $modelLabel       = 'Turno';
    protected static ?string $pluralModelLabel = 'Turnos';
    protected static ?int    $navigationSort   = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')
                ->label('Nombre del Turno')
                ->required()
                ->maxLength(255),
            TimePicker::make('hora_entrada')
                ->label('Hora de Entrada')
                ->seconds(false),
            TimePicker::make('hora_salida')
                ->label('Hora de Salida')
                ->seconds(false),
            TextInput::make('abreviatura')
                ->label('Abreviatura')
                ->maxLength(10)
                ->placeholder('D1'),
            Select::make('tipo_turno')
                ->label('Tipo de Turno')
                ->options([
                    'diurno'   => 'Diurno',
                    'nocturno' => 'Nocturno',
                    'rotativo' => 'Rotativo',
                ]),
            ColorPicker::make('color')
                ->label('Color en Grilla'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->paginationPageOptions([10, 25, 50, 100])
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'programaciones as empleados_hoy' => fn ($q) => $q
                    ->whereDate('fecha', today())
                    ->where('estado', '!=', 'cancelado'),
            ]))
            ->columns([
                TextColumn::make('nombre')
                    ->label('Turno')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => TurnoResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('hora_entrada')
                    ->label('Entrada')
                    ->sortable(),
                TextColumn::make('hora_salida')
                    ->label('Salida')
                    ->sortable(),
                TextColumn::make('abreviatura')
                    ->label('Abrev.')
                    ->badge()
                    ->color(fn ($record) => $record->color ? 'gray' : 'primary'),
                TextColumn::make('tipo_turno')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'diurno'   => 'warning',
                        'nocturno' => 'info',
                        'rotativo' => 'success',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'diurno'   => 'Diurno',
                        'nocturno' => 'Nocturno',
                        'rotativo' => 'Rotativo',
                        default    => '—',
                    }),
                TextColumn::make('empleados_hoy')
                    ->label('Hoy')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
            ])
            ->actions([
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
            'index'  => Pages\ListTurnos::route('/'),
            'create' => Pages\CreateTurno::route('/create'),
            'edit'   => Pages\EditTurno::route('/{record}/edit'),
        ];
    }
}
