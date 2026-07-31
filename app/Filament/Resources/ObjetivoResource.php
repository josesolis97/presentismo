<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ObjetivoResource\Pages;
use App\Filament\Resources\ObjetivoResource\RelationManagers\ElementosRelationManager;
use App\Models\Convenio;
use App\Models\Objetivo;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Width;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ObjetivoResource extends Resource
{
    protected static ?string $model = Objetivo::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-flag';
    protected static string|\UnitEnum|null  $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Objetivos';
    protected static ?string $modelLabel       = 'Objetivo';
    protected static ?string $pluralModelLabel = 'Objetivos';
    protected static ?int    $navigationSort   = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Datos del Objetivo')->tabs([

                Tabs\Tab::make('Identificación')
                    ->icon('heroicon-o-identification')
                    ->columns(3)
                    ->schema([
                        TextInput::make('codigoObjetivo')
                            ->label('Código Objetivo')
                            ->maxLength(50),
                        TextInput::make('codigoH')
                            ->label('Código H')
                            ->maxLength(50),
                        TextInput::make('nombre')
                            ->label('Nombre del Objetivo')
                            ->required()
                            ->maxLength(255),
                    ]),

                Tabs\Tab::make('Empresa')
                    ->icon('heroicon-o-building-office')
                    ->columns(2)
                    ->schema([
                        TextInput::make('empresa')
                            ->label('Empresa')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('seccion')
                            ->label('Sección')
                            ->maxLength(100),
                        TextInput::make('zonaDGI')
                            ->label('Zona DGI')
                            ->maxLength(50),
                        Select::make('convenio_id')
                            ->label('Convenio CCT')
                            ->options(Convenio::where('activo', true)->pluck('nombre', 'id'))
                            ->searchable()
                            ->nullable()
                            ->helperText('Convenio aplicable a los empleados de este objetivo'),
                    ]),

                Tabs\Tab::make('Domicilio')
                    ->icon('heroicon-o-map-pin')
                    ->columns(3)
                    ->schema([
                        TextInput::make('direccion')
                            ->label('Dirección')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('entreCalles')
                            ->label('Entre calles')
                            ->maxLength(255),
                        TextInput::make('barrio')
                            ->label('Barrio')
                            ->maxLength(100),
                        TextInput::make('localidad')
                            ->label('Localidad')
                            ->maxLength(100),
                        TextInput::make('partido')
                            ->label('Partido')
                            ->maxLength(100),
                        TextInput::make('provincia')
                            ->label('Provincia')
                            ->maxLength(100),
                        TextInput::make('codigoPostal')
                            ->label('Código Postal')
                            ->maxLength(10),
                    ]),

                Tabs\Tab::make('Contacto y Fechas')
                    ->icon('heroicon-o-phone')
                    ->columns(2)
                    ->schema([
                        Textarea::make('telefonos')
                            ->label('Teléfonos')
                            ->rows(2)
                            ->placeholder('Ej: 011-4512-3456 / 011-4512-3457')
                            ->columnSpanFull(),
                        DatePicker::make('fechaInicio')
                            ->label('Fecha Inicio')
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('fechaFin')
                            ->label('Fecha Fin')
                            ->displayFormat('d/m/Y'),
                    ]),

                Tabs\Tab::make('Observaciones')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->schema([
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('codigoObjetivo')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nombre')
                    ->label('Objetivo')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => ObjetivoResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('empresa')
                    ->label('Empresa')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('localidad')
                    ->label('Localidad')
                    ->toggleable(),
                TextColumn::make('partido')
                    ->label('Partido')
                    ->toggleable(),
                TextColumn::make('telefonos')
                    ->label('Teléfonos')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('empleados_count')
                    ->label('Empleados')
                    ->counts('empleados')
                    ->badge()
                    ->color('info'),
                TextColumn::make('fechaInicio')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('fechaFin')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nombre')
            ->actions([
                Action::make('verQr')
                    ->label('Ver QR')
                    ->icon('heroicon-o-qr-code')
                    ->modalHeading(fn ($record) => 'QR — ' . $record->nombre)
                    ->modalContent(function ($record) {
                        $qrService = app(\App\Services\QrService::class);
                        $data      = $qrService->generateQrData($record->id);
                        $qrImage   = $qrService->generateQrImageBase64($record->id);

                        return view('filament.modals.qr-objetivo', [
                            'objetivo'         => $record,
                            'qrImage'          => $qrImage,
                            'expiresInSeconds' => $data['expires_in_seconds'],
                        ]);
                    })
                    ->modalWidth(Width::Small)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ElementosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListObjetivos::route('/'),
            'create' => Pages\CreateObjetivo::route('/create'),
            'edit'   => Pages\EditObjetivo::route('/{record}/edit'),
        ];
    }
}
