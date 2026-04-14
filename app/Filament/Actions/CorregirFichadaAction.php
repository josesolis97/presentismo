<?php

namespace App\Filament\Actions;

use App\Enums\EstadoFichada;
use App\Models\CierreMensual;
use App\Models\Fichada;
use App\Models\LogFichada;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

class CorregirFichadaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'corregir';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Corregir')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading('Corregir Fichada')
            ->modalDescription('Se preservará el registro original como "corregido". Esta acción queda registrada en el log de auditoría.')
            ->modalWidth('2xl')
            ->fillForm(fn (Fichada $record): array => [
                'hora_entrada'     => $record->hora_entrada,
                'hora_salida'      => $record->hora_salida,
                'estado'           => $record->estado instanceof \BackedEnum
                                       ? $record->estado->value
                                       : $record->estado,
                'minutos_tardanza' => $record->minutos_tardanza,
                'justificado'      => $record->justificado,
                'observacion'      => $record->observacion,
            ])
            ->form([
                Section::make('Valores Corregidos')->columns(2)->schema([
                    TimePicker::make('hora_entrada')
                        ->label('Hora Entrada')
                        ->seconds(false),
                    TimePicker::make('hora_salida')
                        ->label('Hora Salida')
                        ->seconds(false),
                    Select::make('estado')
                        ->label('Estado')
                        ->options(collect(EstadoFichada::cases())->mapWithKeys(
                            fn ($e) => [$e->value => $e->getLabel()]
                        ))
                        ->required(),
                    TextInput::make('minutos_tardanza')
                        ->label('Minutos Tardanza')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Toggle::make('justificado')
                        ->label('Justificado')
                        ->default(false),
                    Textarea::make('observacion')
                        ->label('Observación')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
                Section::make('Justificación de la Corrección')->schema([
                    Textarea::make('motivo_correccion')
                        ->label('Motivo de la corrección')
                        ->required()
                        ->minLength(10)
                        ->rows(3)
                        ->placeholder('Describa el motivo de la corrección (requerido para auditoría).')
                        ->columnSpanFull(),
                ]),
            ])
            ->action(function (Fichada $record, array $data): void {
                if (CierreMensual::esCerrado($record->fecha)) {
                    Notification::make()
                        ->danger()
                        ->title('Mes cerrado')
                        ->body('Este mes ya fue cerrado. Debe reabrirse para realizar correcciones.')
                        ->persistent()
                        ->send();
                    return;
                }

                DB::transaction(function () use ($record, $data): void {
                    $snapshotAnterior = [
                        'hora_entrada'     => $record->hora_entrada,
                        'hora_salida'      => $record->hora_salida,
                        'estado'           => $record->estado instanceof \BackedEnum
                                               ? $record->estado->value
                                               : $record->estado,
                        'minutos_tardanza' => $record->minutos_tardanza,
                        'justificado'      => $record->justificado,
                        'observacion'      => $record->observacion,
                    ];

                    // 1. Marcar el registro original como 'corregido' (sin disparar observer)
                    $record->updateQuietly([
                        'estado_registro'   => 'corregido',
                        'motivo_correccion' => $data['motivo_correccion'],
                    ]);

                    // 2. Crear nuevo registro activo con los valores corregidos
                    $nueva = Fichada::create([
                        'empleado_id'       => $record->empleado_id,
                        'fecha'             => $record->fecha,
                        'hora_entrada'      => $data['hora_entrada'],
                        'hora_salida'       => $data['hora_salida'],
                        'estado'            => $data['estado'],
                        'minutos_tardanza'  => $data['minutos_tardanza'] ?? 0,
                        'justificado'       => $data['justificado'] ?? false,
                        'observacion'       => $data['observacion'] ?? null,
                        'estado_registro'   => 'activo',
                        'fichada_padre_id'  => $record->id,
                        'motivo_correccion' => $data['motivo_correccion'],
                    ]);

                    // 3. Registrar en el log de auditoría
                    LogFichada::create([
                        'fichada_id'       => $nueva->id,
                        'empleado_id'      => $record->empleado_id,
                        'accion'           => 'correccion',
                        'campo_modificado' => null,
                        'valor_anterior'   => json_encode($snapshotAnterior),
                        'valor_nuevo'      => json_encode([
                            'hora_entrada'     => $data['hora_entrada'],
                            'hora_salida'      => $data['hora_salida'],
                            'estado'           => $data['estado'],
                            'minutos_tardanza' => $data['minutos_tardanza'] ?? 0,
                            'justificado'      => $data['justificado'] ?? false,
                            'observacion'      => $data['observacion'] ?? null,
                        ]),
                        'user_id'          => Auth::id(),
                        'motivo'           => $data['motivo_correccion'],
                        'ip_address'       => Request::ip(),
                        'created_at'       => now(),
                    ]);
                });
            })
            ->successNotificationTitle('Fichada corregida y registrada en auditoría');
    }
}
