<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar caché de permisos
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ── Permisos ──────────────────────────────────────────────
        $permisos = [
            // Empleados
            'ver empleados',
            'crear empleados',
            'editar empleados',
            'eliminar empleados',
            // Fichadas
            'ver fichadas',
            'crear fichadas',
            'editar fichadas',
            'eliminar fichadas',
            'exportar fichadas',
            // Configuración
            'gestionar configuracion',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        // ── Roles ─────────────────────────────────────────────────
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin',  'guard_name' => 'web']);
        $rrhh       = Role::firstOrCreate(['name' => 'rrhh',         'guard_name' => 'web']);
        $supervisor = Role::firstOrCreate(['name' => 'supervisor',   'guard_name' => 'web']);
        $operador   = Role::firstOrCreate(['name' => 'operador',     'guard_name' => 'web']);

        // super_admin: todo
        $superAdmin->givePermissionTo(Permission::all());

        // rrhh: gestión completa de empleados y fichadas
        $rrhh->givePermissionTo([
            'ver empleados', 'crear empleados', 'editar empleados',
            'ver fichadas', 'crear fichadas', 'editar fichadas', 'exportar fichadas',
        ]);

        // supervisor: solo ver y exportar
        $supervisor->givePermissionTo([
            'ver empleados',
            'ver fichadas', 'exportar fichadas',
        ]);

        // operador: solo registrar asistencia
        $operador->givePermissionTo([
            'ver fichadas', 'crear fichadas',
        ]);

        // ── Usuario Administrador por defecto ─────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@presentismo.ar'],
            [
                'name'     => 'Administrador',
                'password' => Hash::make('Admin1234!'),
            ]
        );
        $admin->assignRole('super_admin');

        $this->command->info('✓ Roles y permisos creados correctamente.');
        $this->command->info('✓ Usuario admin: admin@presentismo.ar / Admin1234!');
    }
}
