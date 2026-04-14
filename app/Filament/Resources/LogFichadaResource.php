<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LogFichadaResource\Pages;
use App\Models\LogFichada;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LogFichadaResource extends Resource
{
    protected static ?string $model = LogFichada::class;
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null  $navigationGroup = 'Auditoría';
    protected static ?string $navigationLabel  = 'Log de Fichadas';
    protected static ?string $modelLabel       = 'Log';
    protected static ?string $pluralModelLabel = 'Logs de Fichadas';
    protected static ?int    $navigationSort   = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    // Sin crear/editar/borrar — sólo lectura
    public static function canCreate(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha/Hora')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('accion')
                    ->label('Acción')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'creacion'   => 'success',
                        'correccion' => 'warning',
                        'anulacion'  => 'danger',
                        default      => 'gray',
                    }),
                TextColumn::make('empleado.nombreCompleto')
                    ->label('Empleado')
                    ->searchable(['apellido', 'nombre'])
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Modificó')
                    ->searchable()
                    ->default('—'),
                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->limit(60)
                    ->tooltip(fn (LogFichada $record) => $record->motivo),
                TextColumn::make('valor_anterior')
                    ->label('Antes')
                    ->formatStateUsing(fn (?string $state) => $state ? $state : '—')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('valor_nuevo')
                    ->label('Después')
                    ->formatStateUsing(fn (?string $state) => $state ? $state : '—')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('accion')
                    ->label('Acción')
                    ->options([
                        'creacion'   => 'Creación',
                        'correccion' => 'Corrección',
                        'anulacion'  => 'Anulación',
                    ]),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLogFichadas::route('/'),
        ];
    }
}
