<?php

namespace Database\Seeders;

use App\Models\Convenio;
use App\Models\ReglaHoraExtra;
use Illuminate\Database\Seeder;

class ConveniosSeeder extends Seeder
{
    public function run(): void
    {
        // ── UPSRA ─────────────────────────────────────────────────────
        // Unión del Personal de Seguridad de la República Argentina
        $upsra = Convenio::updateOrCreate(
            ['nombre' => 'UPSRA'],
            [
                'descripcion' => 'Convenio Colectivo de Trabajo — Unión del Personal de Seguridad de la República Argentina. Actividad: vigilancia y seguridad privada.',
                'activo'      => true,
            ]
        );

        $reglasUPSRA = [
            // Día laboral / Sábado: ordinario hasta 8hs, extra 50% después
            ['nombre' => 'Laboral — Hora ordinaria (hasta 8hs)',         'tipo_dia' => 'laboral',         'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 0.00,  'orden' => 1],
            ['nombre' => 'Laboral — Hora extra al 50% (más de 8hs)',     'tipo_dia' => 'laboral',         'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 8.00, 'porcentaje_recargo' => 50.00, 'orden' => 2],
            ['nombre' => 'Sábado — Hora ordinaria (hasta 8hs)',          'tipo_dia' => 'sabado',          'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 0.00,  'orden' => 3],
            ['nombre' => 'Sábado — Hora extra al 50% (más de 8hs)',      'tipo_dia' => 'sabado',          'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 8.00, 'porcentaje_recargo' => 50.00, 'orden' => 4],
            // Domingo: toda la jornada al 100%
            ['nombre' => 'Domingo — Jornada completa al 100%',           'tipo_dia' => 'domingo',         'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 100.00,'orden' => 5],
            // Feriado: toda la jornada al 100%
            ['nombre' => 'Feriado — Jornada completa al 100%',           'tipo_dia' => 'feriado',         'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 100.00,'orden' => 6],
            // Franco trabajado: toda la jornada al 100%
            ['nombre' => 'Franco Trabajado — Jornada completa al 100%',  'tipo_dia' => 'franco_trabajado','franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 100.00,'orden' => 7],
        ];

        foreach ($reglasUPSRA as $r) {
            ReglaHoraExtra::updateOrCreate(
                ['convenio_id' => $upsra->id, 'nombre' => $r['nombre']],
                array_merge($r, ['convenio_id' => $upsra->id, 'activo' => true])
            );
        }

        // ── COMERCIO ──────────────────────────────────────────────────
        $comercio = Convenio::updateOrCreate(
            ['nombre' => 'Comercio (CCT 130/75)'],
            [
                'descripcion' => 'Convenio Colectivo de Trabajo 130/75 — Empleados de Comercio. Federación Argentina de Empleados de Comercio y Servicios (FAECYS).',
                'activo'      => true,
            ]
        );

        $reglasComercio = [
            ['nombre' => 'Laboral — Hora ordinaria (hasta 8hs)',     'tipo_dia' => 'laboral', 'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 0.00,  'orden' => 1],
            ['nombre' => 'Laboral — Hora extra al 50% (más de 8hs)', 'tipo_dia' => 'laboral', 'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 8.00, 'porcentaje_recargo' => 50.00, 'orden' => 2],
            ['nombre' => 'Domingo / Feriado — Hora al 100%',         'tipo_dia' => 'domingo', 'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 100.00,'orden' => 3],
            ['nombre' => 'Feriado — Hora al 100%',                   'tipo_dia' => 'feriado', 'franja' => 'cualquiera', 'base_calculo' => 'diaria', 'horas_umbral' => 0.00, 'porcentaje_recargo' => 100.00,'orden' => 4],
        ];

        foreach ($reglasComercio as $r) {
            ReglaHoraExtra::updateOrCreate(
                ['convenio_id' => $comercio->id, 'nombre' => $r['nombre']],
                array_merge($r, ['convenio_id' => $comercio->id, 'activo' => true])
            );
        }

        // ── UOCRA ─────────────────────────────────────────────────────
        Convenio::updateOrCreate(
            ['nombre' => 'Construcción (UOCRA)'],
            [
                'descripcion' => 'Convenio Colectivo de Trabajo — Unión Obrera de la Construcción de la República Argentina.',
                'activo'      => true,
            ]
        );
        // Las reglas de UOCRA se configuran manualmente por su complejidad y variabilidad.
    }
}
