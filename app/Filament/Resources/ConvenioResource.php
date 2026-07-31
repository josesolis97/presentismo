<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConvenioResource\Pages;
use App\Models\Convenio;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConvenioResource extends Resource
{
    protected static ?string $model = Convenio::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-document-text';
    protected static string|\UnitEnum|null   $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Convenios (CCT)';
    protected static ?string $modelLabel       = 'Convenio';
    protected static ?string $pluralModelLabel = 'Convenios (CCT)';
    protected static ?int    $navigationSort   = 6;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    private static array $tiposDia = [
        'laboral'          => 'Día Laboral',
        'sabado'           => 'Sábado',
        'domingo'          => 'Domingo',
        'feriado'          => 'Feriado',
        'franco_trabajado' => 'Franco Trabajado',
    ];

    private static array $franjas = [
        'diurna'     => 'Diurna (06:00–21:00)',
        'nocturna'   => 'Nocturna (21:00–06:00)',
        'cualquiera' => 'Cualquiera',
    ];

    private static array $basesCalculo = [
        'diaria'  => 'Diaria (umbral por jornada)',
        'semanal' => 'Semanal (umbral por semana)',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make()->tabs([

                /* ── Tab 1: Datos del Convenio ──────────────────── */
                Tabs\Tab::make('Convenio')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del Convenio / CCT')
                            ->required()
                            ->maxLength(100)
                            ->columnSpanFull()
                            ->placeholder('Ej: UPSRA, Comercio CCT 130/75, Empleados de Seguridad'),

                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Descripción breve, número de decreto, vigencia, etc.'),

                        Toggle::make('activo')
                            ->label('Convenio activo')
                            ->default(true)
                            ->helperText('Los convenios inactivos no se asignan a nuevos empleados.'),
                    ])
                    ->columns(2),

                /* ── Tab 2: Reglas de Horas Extra ────────────────── */
                Tabs\Tab::make('Reglas de Horas Extra')
                    ->icon('heroicon-o-clock')
                    ->badge(fn ($record) => $record?->reglas()->count() ?: null)
                    ->schema([
                        Section::make()
                            ->description('Las reglas se aplican en orden ascendente. Umbral 0 = toda la jornada. Ejemplo feriado: tipo_dia=Feriado, umbral=0, recargo=100%.')
                            ->schema([
                                Repeater::make('reglas')
                                    ->relationship('reglas')
                                    ->schema([

                                        /* Fila 1: descripción de la regla */
                                        TextInput::make('nombre')
                                            ->label('Descripción de la regla')
                                            ->required()
                                            ->maxLength(200)
                                            ->placeholder('Ej: Hora extra diurna laboral, Feriado jornada completa')
                                            ->columnSpanFull(),

                                        /* Fila 2: clasificación */
                                        Select::make('tipo_dia')
                                            ->label('Tipo de Día')
                                            ->options(self::$tiposDia)
                                            ->required()
                                            ->default('laboral')
                                            ->native(false),

                                        Select::make('franja')
                                            ->label('Franja Horaria')
                                            ->options(self::$franjas)
                                            ->required()
                                            ->default('cualquiera')
                                            ->native(false),

                                        Select::make('base_calculo')
                                            ->label('Base de Cálculo')
                                            ->options(self::$basesCalculo)
                                            ->required()
                                            ->default('diaria')
                                            ->native(false),

                                        Toggle::make('activo')
                                            ->label('Regla activa')
                                            ->default(true)
                                            ->inline(false),

                                        /* Fila 3: valores numéricos — más espacio */
                                        TextInput::make('horas_umbral')
                                            ->label('Umbral (hs)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->step(0.5)
                                            ->default(0)
                                            ->suffix('hs')
                                            ->helperText('0 = desde la 1ra hora; 8 = después de 8hs'),

                                        TextInput::make('porcentaje_recargo')
                                            ->label('Recargo (%)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->step(0.5)
                                            ->default(100)
                                            ->suffix('%')
                                            ->helperText('0 = ordinario | 50 = +50% | 100 = doble'),

                                        TextInput::make('orden')
                                            ->label('Orden de aplicación')
                                            ->numeric()
                                            ->minValue(1)
                                            ->step(1)
                                            ->default(10)
                                            ->helperText('Menor = se aplica primero'),

                                    ])
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->reorderable('orden')
                                    ->orderColumn('orden')
                                    ->collapsible()
                                    ->collapsed(false)
                                    ->itemLabel(fn (array $state): string =>
                                        sprintf(
                                            '%s  [%s]  %s%%  (umbral: %shs)',
                                            $state['nombre']              ?? '—',
                                            self::$tiposDia[$state['tipo_dia'] ?? ''] ?? ($state['tipo_dia'] ?? '?'),
                                            $state['porcentaje_recargo']  ?? '?',
                                            $state['horas_umbral']        ?? '?',
                                        )
                                    )
                                    ->addActionLabel('+ Agregar Regla'),
                            ]),
                    ]),

            ])->columnSpanFull(),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('nombre')
                    ->label('Convenio')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->url(fn ($record) => ConvenioResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(55)
                    ->toggleable()
                    ->placeholder('—'),

                TextColumn::make('reglas_count')
                    ->label('Reglas')
                    ->counts('reglas')
                    ->badge()
                    ->color('info'),

                TextColumn::make('empleados_count')
                    ->label('Empleados')
                    ->counts('empleados')
                    ->badge()
                    ->color('success'),

                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListConvenios::route('/'),
            'create' => Pages\CreateConvenio::route('/create'),
            'edit'   => Pages\EditConvenio::route('/{record}/edit'),
        ];
    }
}
