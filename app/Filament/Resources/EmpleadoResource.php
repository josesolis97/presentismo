<?php

namespace App\Filament\Resources;

use App\Enums\EstadoCivil;
use App\Enums\ModalidadContratacion;
use App\Enums\MotivoBaja;
use App\Enums\Sexo;
use App\Enums\TipoCuenta;
use App\Filament\Resources\EmpleadoResource\Pages;
use App\Models\Cargo;
use App\Models\Convenio;
use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\Sector;
use App\Models\Turno;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmpleadoResource extends Resource
{
    protected static ?string $model = Empleado::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-users';
    protected static string|\UnitEnum|null  $navigationGroup = 'Recursos Humanos';
    protected static ?string $navigationLabel  = 'Empleados';
    protected static ?string $modelLabel       = 'Empleado';
    protected static ?string $pluralModelLabel = 'Empleados';
    protected static ?int    $navigationSort   = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Datos del Empleado')->tabs([

                // ─── DATOS PERSONALES ─────────────────────────────────
                Tabs\Tab::make('Datos Personales')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        Section::make()->columns(3)->schema([
                            TextInput::make('legajo')
                                ->label('Legajo')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(50),
                            TextInput::make('pin')
                                ->label('PIN App Móvil')
                                ->password()
                                ->revealable()
                                ->minLength(4)
                                ->maxLength(6)
                                ->hint('Dejar vacío para no modificar')
                                ->dehydrated(fn ($state) => filled($state))
                                ->columnSpan(1),
                            TextInput::make('nombre')
                                ->label('Nombre')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('apellido')
                                ->label('Apellido')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('dni')
                                ->label('DNI')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(20),
                            TextInput::make('cuil')
                                ->label('CUIL')
                                ->maxLength(20)
                                ->placeholder('20-12345678-9'),
                            TextInput::make('cedulaIdentidad')
                                ->label('Cédula de Identidad')
                                ->maxLength(50),
                            DatePicker::make('fechaNacimiento')
                                ->label('Fecha de Nacimiento')
                                ->displayFormat('d/m/Y')
                                ->maxDate(now()->subYears(14)),
                            Select::make('sexo')
                                ->label('Sexo')
                                ->options(Sexo::class),
                            Select::make('estadoCivil')
                                ->label('Estado Civil')
                                ->options(EstadoCivil::class),
                            TextInput::make('lugarNacimiento')
                                ->label('Lugar de Nacimiento')
                                ->maxLength(100),
                            TextInput::make('nacionalidad')
                                ->label('Nacionalidad')
                                ->default('Argentina')
                                ->maxLength(100),
                            TextInput::make('celular')
                                ->label('Celular')
                                ->tel()
                                ->maxLength(30),
                            TextInput::make('telefono')
                                ->label('Teléfono')
                                ->tel()
                                ->maxLength(30),
                        ]),
                    ]),

                // ─── DOMICILIO ─────────────────────────────────────────
                Tabs\Tab::make('Domicilio')
                    ->icon('heroicon-o-map-pin')
                    ->schema([
                        Section::make()->columns(3)->schema([
                            TextInput::make('provincia')
                                ->label('Provincia')
                                ->default('Buenos Aires')
                                ->maxLength(100),
                            TextInput::make('partido')
                                ->label('Partido')
                                ->maxLength(100),
                            TextInput::make('localidad')
                                ->label('Localidad')
                                ->maxLength(100),
                            TextInput::make('barrio')
                                ->label('Barrio')
                                ->maxLength(100),
                            TextInput::make('calle')
                                ->label('Calle')
                                ->maxLength(150),
                            TextInput::make('numero')
                                ->label('Número')
                                ->maxLength(20),
                            TextInput::make('piso')
                                ->label('Piso')
                                ->maxLength(10),
                            TextInput::make('departamento')
                                ->label('Departamento')
                                ->maxLength(10),
                            TextInput::make('entreCalle')
                                ->label('Entre Calle')
                                ->maxLength(150),
                            TextInput::make('yCalle')
                                ->label('Y Calle')
                                ->maxLength(150),
                            TextInput::make('codigoPostal')
                                ->label('Código Postal')
                                ->maxLength(10),
                        ]),
                    ]),

                // ─── DATOS LABORALES ───────────────────────────────────
                Tabs\Tab::make('Datos Laborales')
                    ->icon('heroicon-o-building-office-2')
                    ->schema([
                        Section::make()->columns(3)->schema([
                            Select::make('sectorId')
                                ->label('Sección')
                                ->options(Sector::pluck('nombre', 'id'))
                                ->searchable()
                                ->required(),
                            Select::make('cargoId')
                                ->label('Categoría')
                                ->options(Cargo::pluck('nombre', 'id'))
                                ->searchable()
                                ->required(),
                            Select::make('turnoId')
                                ->label('Turno')
                                ->options(Turno::pluck('nombre', 'id'))
                                ->searchable()
                                ->required(),
                            Select::make('objetivos')
                                ->label('Objetivos')
                                ->multiple()
                                ->relationship('objetivos', 'nombre')
                                ->searchable()
                                ->preload()
                                ->nullable(),
                            Select::make('convenio_id')
                                ->label('Convenio CCT')
                                ->options(Convenio::where('activo', true)->pluck('nombre', 'id'))
                                ->searchable()
                                ->nullable()
                                ->helperText('Si vacío, hereda el convenio del objetivo'),
                            Select::make('modalidadContratacion')
                                ->label('Modalidad de Contratación')
                                ->options(ModalidadContratacion::class),
                            Toggle::make('activo')
                                ->label('Activo')
                                ->default(true)
                                ->inline(false)
                                ->live(),
                            DatePicker::make('fechaIngreso')
                                ->label('Fecha de Ingreso')
                                ->displayFormat('d/m/Y')
                                ->required(),
                            DatePicker::make('fechaBaja')
                                ->label('Fecha de Baja')
                                ->displayFormat('d/m/Y')
                                ->nullable()
                                ->visible(fn ($get) => ! $get('activo')),
                            Select::make('motivoBaja')
                                ->label('Motivo de Baja')
                                ->options(MotivoBaja::class)
                                ->nullable()
                                ->live()
                                ->visible(fn ($get) => ! $get('activo')),
                            TextInput::make('motivoBajaDetalle')
                                ->label('Detalle del motivo')
                                ->placeholder('Especificá el motivo...')
                                ->maxLength(500)
                                ->nullable()
                                ->visible(fn ($get) => ! $get('activo') && (
                                    $get('motivoBaja') === MotivoBaja::Otro ||
                                    $get('motivoBaja') === MotivoBaja::Otro->value
                                )),
                        ]),
                    ]),

                // ─── DATOS BANCARIOS ───────────────────────────────────
                Tabs\Tab::make('Datos Bancarios')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Section::make()->columns(3)->schema([
                            TextInput::make('banco')
                                ->label('Banco')
                                ->maxLength(100),
                            Select::make('tipoCuenta')
                                ->label('Tipo de Cuenta')
                                ->options(TipoCuenta::class),
                            TextInput::make('opcionHaberes')
                                ->label('Opción de Haberes')
                                ->maxLength(50),
                            TextInput::make('sucursal')
                                ->label('Sucursal')
                                ->maxLength(50),
                            TextInput::make('dvSucursal')
                                ->label('DV Sucursal')
                                ->maxLength(10),
                            TextInput::make('numeroCuenta')
                                ->label('Número de Cuenta')
                                ->maxLength(50),
                            TextInput::make('dvCuenta')
                                ->label('DV Cuenta')
                                ->maxLength(10),
                            TextInput::make('sufijoCuenta')
                                ->label('Sufijo Cuenta')
                                ->maxLength(20),
                            TextInput::make('cbu')
                                ->label('CBU')
                                ->maxLength(22)
                                ->nullable(),
                        ]),
                    ]),

            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('apellido')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('legajo')
                    ->label('Legajo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('apellido')
                    ->label('Apellido')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => strtoupper($state))
                    ->url(fn ($record) => EmpleadoResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('dni')
                    ->label('DNI')
                    ->searchable(),
                TextColumn::make('sector.nombre')
                    ->label('Sección')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('cargo.nombre')
                    ->label('Categoría')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('turno.nombre')
                    ->label('Turno')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('modalidadContratacion')
                    ->label('Modalidad')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('fechaIngreso')
                    ->label('Ingreso')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('sectorId')
                    ->label('Sección')
                    ->options(Sector::pluck('nombre', 'id'))
                    ->searchable(),
                SelectFilter::make('cargoId')
                    ->label('Categoría')
                    ->options(Cargo::pluck('nombre', 'id'))
                    ->searchable(),
                SelectFilter::make('turnoId')
                    ->label('Turno')
                    ->options(Turno::pluck('nombre', 'id')),
                SelectFilter::make('modalidadContratacion')
                    ->label('Modalidad')
                    ->options(
                        collect(ModalidadContratacion::cases())
                            ->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])
                            ->toArray()
                    ),
                TernaryFilter::make('activo')
                    ->label('Estado')
                    ->trueLabel('Solo activos')
                    ->falseLabel('Solo dados de baja')
                    ->native(false),
            ])
            ->filtersFormColumns(3)
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\EntregasIndumentariaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListEmpleados::route('/'),
            'create' => Pages\CreateEmpleado::route('/create'),
            'edit'   => Pages\EditEmpleado::route('/{record}/edit'),
        ];
    }
}
