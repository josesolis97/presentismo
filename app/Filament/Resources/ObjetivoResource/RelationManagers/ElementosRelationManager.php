<?php

namespace App\Filament\Resources\ObjetivoResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ElementosRelationManager extends RelationManager
{
    protected static string $relationship = 'elementos';
    protected static ?string $title       = 'Elementos del Objetivo';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')
                ->label('Elemento')
                ->placeholder('Ej: Linterna, Llave, Cuaderno')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('descripcion')
                ->label('Descripción')
                ->placeholder('Ej: Linterna de mano LED')
                ->maxLength(500)
                ->columnSpanFull(),
            TextInput::make('cantidad')
                ->label('Cantidad')
                ->numeric()
                ->minValue(1)
                ->default(1)
                ->required(),
            Textarea::make('observaciones')
                ->label('Observaciones')
                ->rows(2)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->label('Elemento')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('cantidad')
                    ->label('Cantidad')
                    ->sortable()
                    ->badge()
                    ->color('info'),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()->label('Agregar Elemento'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
