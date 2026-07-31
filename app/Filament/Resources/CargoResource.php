<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CargoResource\Pages;
use App\Models\Cargo;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CargoResource extends Resource
{
    protected static ?string $model = Cargo::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-briefcase';
    protected static string|\UnitEnum|null  $navigationGroup = 'Configuración';
    protected static ?string $navigationLabel  = 'Categorías';
    protected static ?string $modelLabel       = 'Categoría';
    protected static ?string $pluralModelLabel = 'Categorías';
    protected static ?int    $navigationSort   = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')
                ->label('Nombre de la Categoría')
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
                    ->label('Categoría')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => CargoResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('empleados_count')
                    ->label('Empleados')
                    ->counts('empleados')
                    ->badge()
                    ->color('info'),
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
            'index'  => Pages\ListCargos::route('/'),
            'create' => Pages\CreateCargo::route('/create'),
            'edit'   => Pages\EditCargo::route('/{record}/edit'),
        ];
    }
}
