<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FeriadoResource\Pages;
use App\Models\Feriado;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeriadoResource extends Resource
{
    protected static ?string $model = Feriado::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null  $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Feriados';
    protected static ?string $modelLabel       = 'Feriado';
    protected static ?string $pluralModelLabel = 'Feriados';
    protected static ?int    $navigationSort   = 5;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    private static array $tiposOptions = [
        'nacional_inamovible'  => 'Nacional Inamovible',
        'nacional_trasladable' => 'Nacional Trasladable',
        'no_laborable'         => 'No Laborable',
        'puente'               => 'Puente',
        'turistico'            => 'Turístico',
        'provincial'           => 'Provincial',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del Feriado')->columns(2)->schema([
                DatePicker::make('fecha')
                    ->label('Fecha Efectiva')
                    ->displayFormat('d/m/Y')
                    ->required(),
                TextInput::make('nombre')
                    ->label('Nombre del Feriado')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('tipo')
                    ->label('Tipo')
                    ->options(self::$tiposOptions)
                    ->required()
                    ->default('nacional_inamovible'),
                TextInput::make('ley_decreto')
                    ->label('Ley / Decreto')
                    ->placeholder('Ej: Ley 21.329')
                    ->maxLength(100),
            ]),

            Section::make('Traslado')->columns(2)->schema([
                Toggle::make('es_trasladable')
                    ->label('Feriado trasladable')
                    ->helperText('Marcar si la ley permite trasladar este feriado a otro día')
                    ->default(false)
                    ->inline(false),
                DatePicker::make('fecha_original')
                    ->label('Fecha Canónica')
                    ->displayFormat('d/m/Y')
                    ->helperText('Completar si fue trasladado (fecha que indica la ley)')
                    ->nullable(),
            ]),

            Section::make('Configuración')->columns(2)->schema([
                Toggle::make('aplica_pago_extra')
                    ->label('Aplica pago adicional')
                    ->helperText('Si el empleado trabaja en este día, percibe recargo')
                    ->default(true)
                    ->inline(false),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true)
                    ->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha', 'asc')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->description(fn ($record) => ucfirst(\Carbon\Carbon::parse($record->fecha)->locale('es')->isoFormat('dddd')))
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Feriado')
                    ->searchable()
                    ->wrap()
                    ->url(fn ($record) => FeriadoResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state) => self::$tiposOptions[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'nacional_inamovible'  => 'danger',
                        'nacional_trasladable' => 'warning',
                        'no_laborable'         => 'info',
                        'puente'               => 'primary',
                        'turistico'            => 'success',
                        'provincial'           => 'gray',
                        default                => 'gray',
                    }),
                IconColumn::make('es_trasladable')
                    ->label('Trasladable')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('fecha_original')
                    ->label('Fecha Original')
                    ->date('d/m/Y')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ley_decreto')
                    ->label('Ley / Decreto')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('aplica_pago_extra')
                    ->label('Pago Extra')
                    ->boolean(),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(self::$tiposOptions),
                SelectFilter::make('anio')
                    ->label('Año')
                    ->options(fn () => Feriado::selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio')
                        ->distinct()
                        ->orderByRaw('anio DESC')
                        ->pluck('anio', 'anio')
                        ->toArray()
                    )
                    ->query(fn ($query, $data) => $data['value']
                        ? $query->whereYear('fecha', $data['value'])
                        : $query
                    ),
            ])
            ->filtersFormColumns(2)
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
            'index'  => Pages\ListFeriados::route('/'),
            'create' => Pages\CreateFeriado::route('/create'),
            'edit'   => Pages\EditFeriado::route('/{record}/edit'),
        ];
    }
}
