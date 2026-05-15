<?php

namespace App\Filament\Resources\AusenciaResource\Pages;

use App\Filament\Resources\AusenciaResource;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;

class ViewAusencia extends ViewRecord
{
    protected static string $resource = AusenciaResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del Empleado')->schema([
                TextEntry::make('empleado.full_name')
                    ->label('Empleado'),
                TextEntry::make('tipoLabel')
                    ->label('Tipo'),
                TextEntry::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aprobado'  => 'success',
                        'rechazado' => 'danger',
                        default     => 'warning',
                    }),
            ])->columns(3),

            Section::make('Período')->schema([
                TextEntry::make('fecha_inicio')
                    ->label('Fecha Inicio')
                    ->date('d/m/Y'),
                TextEntry::make('fecha_fin')
                    ->label('Fecha Fin')
                    ->date('d/m/Y'),
                TextEntry::make('dias')
                    ->label('Días')
                    ->suffix(' días'),
            ])->columns(3),

            Section::make('Detalles')->schema([
                TextEntry::make('motivo')
                    ->label('Motivo / Diagnóstico')
                    ->placeholder('—'),
                TextEntry::make('observaciones')
                    ->label('Observaciones')
                    ->placeholder('—'),
            ])->columns(1),

            Section::make('Documentación')->schema([
                TextEntry::make('archivos')
                    ->label('')
                    ->formatStateUsing(function ($state): ?string {
                        if (empty($state)) return '<span style="color:#9ca3af;">Sin documentos adjuntos</span>';
                        $files = is_array($state) ? $state : json_decode($state, true) ?? [];
                        if (empty($files)) return '<span style="color:#9ca3af;">Sin documentos adjuntos</span>';

                        $html = '<div style="display:flex;flex-wrap:wrap;gap:8px;">';
                        foreach ($files as $file) {
                            $url = asset('storage/' . $file);
                            $filename = basename($file);
                            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                $html .= '<a href="' . $url . '" target="_blank"><img src="' . $url . '" style="max-width:120px;max-height:120px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;cursor:pointer;"></a>';
                            } else {
                                $html .= '<a href="' . $url . '" target="_blank" style="display:inline-flex;align-items:center;gap:4px;padding:8px 12px;background:#f3f4f6;border-radius:6px;text-decoration:none;color:#374151;font-size:14px;">📄 ' . $filename . '</a>';
                            }
                        }
                        $html .= '</div>';
                        return $html;
                    })
                    ->html(),
            ])->columns(1),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make()->requiresConfirmation(),
        ];
    }
}
