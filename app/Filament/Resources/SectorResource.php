<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SectorResource\Pages;
use App\Models\Sector;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SectorResource extends Resource
{
    protected static ?string $model = Sector::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-building-office';
    protected static string|\UnitEnum|null  $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Secciones';
    protected static ?string $modelLabel       = 'Sección';
    protected static ?string $pluralModelLabel = 'Secciones';
    protected static ?int    $navigationSort   = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')
                ->label('Nombre de la Sección')
                ->required()
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                TextColumn::make('nombre')
                    ->label('Sección')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => SectorResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('empleados_count')
                    ->label('Empleados')
                    ->counts('empleados')
                    ->badge()
                    ->color('info'),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index'  => Pages\ListSectores::route('/'),
            'create' => Pages\CreateSector::route('/create'),
            'edit'   => Pages\EditSector::route('/{record}/edit'),
        ];
    }
}
