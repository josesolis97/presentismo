<?php

namespace Database\Seeders;

use App\Models\Feriado;
use Illuminate\Database\Seeder;

class FeriadosSeeder extends Seeder
{
    public function run(): void
    {
        $feriados = [
            // ═══════════════════════════════════════════════════════════
            // 2025  —  Fuente: Ministerio de Trabajo, Empleo y Seguridad Social
            // ═══════════════════════════════════════════════════════════
            ['fecha' => '2025-01-01', 'nombre' => 'Año Nuevo',                                              'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-03-03', 'nombre' => 'Carnaval (lunes)',                                       'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-03-04', 'nombre' => 'Carnaval (martes)',                                      'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-03-24', 'nombre' => 'Día Nacional de la Memoria por la Verdad y la Justicia','tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 25.633'],
            ['fecha' => '2025-04-02', 'nombre' => 'Día del Veterano y de los Caídos en Malvinas',          'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 25.370'],
            ['fecha' => '2025-04-18', 'nombre' => 'Viernes Santo',                                         'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-05-01', 'nombre' => 'Día del Trabajador',                                    'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-05-25', 'nombre' => 'Día de la Revolución de Mayo',                          'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            // 17/6 (martes) → traslado al lunes 16/6
            ['fecha' => '2025-06-16', 'nombre' => 'Paso a la Inmortalidad del Gral. Güemes',               'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2025-06-17', 'ley_decreto' => 'Ley 26.813'],
            ['fecha' => '2025-06-20', 'nombre' => 'Paso a la Inmortalidad del Gral. Belgrano',             'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-07-09', 'nombre' => 'Día de la Independencia',                               'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            // 17/8 (domingo) → traslado al lunes 18/8
            ['fecha' => '2025-08-18', 'nombre' => 'Paso a la Inmortalidad del Gral. San Martín',           'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2025-08-17', 'ley_decreto' => 'Ley 21.329'],
            // 12/10 (domingo) → traslado al lunes 13/10
            ['fecha' => '2025-10-13', 'nombre' => 'Día del Respeto a la Diversidad Cultural',              'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2025-10-12', 'ley_decreto' => 'Ley 21.329'],
            // 20/11 (jueves) → traslado al lunes 24/11
            ['fecha' => '2025-11-24', 'nombre' => 'Día de la Soberanía Nacional',                          'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2025-11-20', 'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-12-08', 'nombre' => 'Inmaculada Concepción de María',                        'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2025-12-25', 'nombre' => 'Navidad',                                               'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],

            // ═══════════════════════════════════════════════════════════
            // 2026  —  Cálculo conforme Ley 21.329 y decretos vigentes
            // ═══════════════════════════════════════════════════════════
            ['fecha' => '2026-01-01', 'nombre' => 'Año Nuevo',                                              'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-02-16', 'nombre' => 'Carnaval (lunes)',                                       'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-02-17', 'nombre' => 'Carnaval (martes)',                                      'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-03-24', 'nombre' => 'Día Nacional de la Memoria por la Verdad y la Justicia','tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 25.633'],
            ['fecha' => '2026-04-02', 'nombre' => 'Día del Veterano y de los Caídos en Malvinas',          'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 25.370'],
            ['fecha' => '2026-04-03', 'nombre' => 'Viernes Santo',                                         'tipo' => 'no_laborable',         'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-05-01', 'nombre' => 'Día del Trabajador',                                    'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-05-25', 'nombre' => 'Día de la Revolución de Mayo',                          'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            // 17/6 (miércoles) → traslado al lunes 15/6
            ['fecha' => '2026-06-15', 'nombre' => 'Paso a la Inmortalidad del Gral. Güemes',               'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2026-06-17', 'ley_decreto' => 'Ley 26.813'],
            ['fecha' => '2026-06-20', 'nombre' => 'Paso a la Inmortalidad del Gral. Belgrano',             'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-07-09', 'nombre' => 'Día de la Independencia',                               'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            // 17/8 (lunes) → permanece el 17/8
            ['fecha' => '2026-08-17', 'nombre' => 'Paso a la Inmortalidad del Gral. San Martín',           'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2026-08-17', 'ley_decreto' => 'Ley 21.329'],
            // 12/10 (lunes) → permanece el 12/10
            ['fecha' => '2026-10-12', 'nombre' => 'Día del Respeto a la Diversidad Cultural',              'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2026-10-12', 'ley_decreto' => 'Ley 21.329'],
            // 20/11 (viernes) → traslado al lunes 23/11
            ['fecha' => '2026-11-23', 'nombre' => 'Día de la Soberanía Nacional',                          'tipo' => 'nacional_trasladable', 'es_trasladable' => true, 'fecha_original' => '2026-11-20', 'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-12-08', 'nombre' => 'Inmaculada Concepción de María',                        'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
            ['fecha' => '2026-12-25', 'nombre' => 'Navidad',                                               'tipo' => 'nacional_inamovible',  'ley_decreto' => 'Ley 21.329'],
        ];

        foreach ($feriados as $f) {
            Feriado::updateOrCreate(
                ['fecha' => $f['fecha']],
                array_merge([
                    'es_trasladable'    => false,
                    'fecha_original'    => null,
                    'aplica_pago_extra' => true,
                    'activo'            => true,
                ], $f)
            );
        }
    }
}
