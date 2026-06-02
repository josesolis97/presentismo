<?php

namespace App\Filament\Resources;

use App\Enums\CategoriaIndumentaria;
use App\Enums\CondicionIndumentaria;
use App\Filament\Resources\IndumentariaResource\Pages;
use App\Models\Indumentaria;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class IndumentariaResource extends Resource
{
    protected static ?string $model = Indumentaria::class;

    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-archive-box';
    protected static string|\UnitEnum|null   $navigationGroup = 'Indumentaria';
    protected static ?string $navigationLabel  = 'Catálogo';
    protected static ?string $modelLabel       = 'Artículo';
    protected static ?string $pluralModelLabel = 'Catálogo de Indumentaria';
    protected static ?int    $navigationSort   = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información del Artículo')->columns(3)->schema([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(150)
                    ->columnSpan(2),
                Select::make('categoria')
                    ->label('Categoría')
                    ->options(CategoriaIndumentaria::class)
                    ->required(),
                Select::make('condicion')
                    ->label('Condición')
                    ->options(CondicionIndumentaria::class)
                    ->default('nuevo')
                    ->required(),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('talla')
                    ->label('Talla / Medida')
                    ->maxLength(20)
                    ->placeholder('M, L, XL, 42, etc.'),
                TextInput::make('stock_actual')
                    ->label('Stock Actual')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->default(0),
                TextInput::make('stock_minimo')
                    ->label('Stock Mínimo')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->default(0)
                    ->helperText('Alerta cuando el stock baje de este valor'),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true)
                    ->inline(false),
            ]),
            Section::make('Foto')->schema([
                FileUpload::make('foto')
                    ->label('')
                    ->image()
                    ->imageEditor()
                    ->directory('indumentaria')
                    ->disk('public')
                    ->nullable()
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->paginationPageOptions([10, 25, 50, 100])
            ->columns([
                ImageColumn::make('foto')
                    ->label('')
                    ->disk('public')
                    ->width(40)
                    ->height(40)
                    ->defaultImageUrl(fn () => null)
                    ->circular(),
                TextColumn::make('nombre')
                    ->label('Artículo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->url(fn (Indumentaria $record): string => IndumentariaResource::getUrl('edit', ['record' => $record]), shouldOpenInNewTab: true),
                TextColumn::make('categoria')
                    ->label('Categoría')
                    ->badge()
                    ->sortable(),
                TextColumn::make('condicion')
                    ->label('Condición')
                    ->badge()
                    ->sortable(),
                TextColumn::make('talla')
                    ->label('Talla')
                    ->placeholder('—'),
                TextColumn::make('stock_actual')
                    ->label('Stock')
                    ->sortable()
                    ->color(fn (Indumentaria $record): string =>
                        $record->stock_actual <= $record->stock_minimo ? 'danger' : 'success'
                    )
                    ->weight('bold'),
                TextColumn::make('stock_minimo')
                    ->label('Mín.')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('categoria')
                    ->label('Categoría')
                    ->options(CategoriaIndumentaria::class),
                SelectFilter::make('condicion')
                    ->label('Condición')
                    ->options(CondicionIndumentaria::class),
                TernaryFilter::make('activo')
                    ->label('Estado')
                    ->trueLabel('Solo activos')
                    ->falseLabel('Solo inactivos')
                    ->native(false),
            ])
            ->filtersFormColumns(3)
            ->actions([
                Action::make('agregar_stock')
                    ->label('+ Stock')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->form([
                        TextInput::make('cantidad')
                            ->label('Cantidad a agregar')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (Indumentaria $record, array $data): void {
                        $record->increment('stock_actual', (int) $data['cantidad']);
                    }),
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
            'index'  => Pages\ListIndumentarias::route('/'),
            'create' => Pages\CreateIndumentaria::route('/create'),
            'edit'   => Pages\EditIndumentaria::route('/{record}/edit'),
        ];
    }
}
