<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Crear tipos ENUM de PostgreSQL solo si no existen
        DB::statement(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'SexoEnum') THEN
                    CREATE TYPE "SexoEnum" AS ENUM ('Masculino', 'Femenino', 'Otro');
                END IF;
            END $$;
        SQL);

        DB::statement(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'EstadoCivilEnum') THEN
                    CREATE TYPE "EstadoCivilEnum" AS ENUM ('Soltero', 'Casado', 'Divorciado', 'Viudo', 'Separado', 'Union_Convivencial');
                END IF;
            END $$;
        SQL);

        DB::statement(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'ModalidadContratacionEnum') THEN
                    CREATE TYPE "ModalidadContratacionEnum" AS ENUM ('Efectivo', 'Contratado', 'Pasante', 'Temporario', 'Planta_Permanente');
                END IF;
            END $$;
        SQL);

        DB::statement(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'TipoCuentaEnum') THEN
                    CREATE TYPE "TipoCuentaEnum" AS ENUM ('Caja_de_Ahorro', 'Cuenta_Corriente');
                END IF;
            END $$;
        SQL);

        // Tabla empleados
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->text('legajo')->unique();
            $table->text('nombre');
            $table->text('apellido');
            $table->text('dni')->unique();
            $table->boolean('activo')->default(true);

            // Relaciones (FK sin constraint para mayor flexibilidad)
            $table->unsignedBigInteger('sectorId');
            $table->unsignedBigInteger('cargoId');
            $table->unsignedBigInteger('turnoId');
            $table->unsignedBigInteger('objetivoId')->nullable();

            // Datos personales
            $table->text('cuil')->nullable();
            $table->text('cedulaIdentidad')->nullable();
            $table->date('fechaNacimiento')->nullable();
            $table->date('fechaIngreso');
            $table->date('fechaBaja')->nullable();
            $table->text('lugarNacimiento')->nullable();
            $table->text('nacionalidad')->nullable();
            $table->text('motivoBaja')->nullable();

            // Contacto
            $table->text('celular')->nullable();
            $table->text('telefono')->nullable();

            // Domicilio
            $table->text('provincia')->nullable();
            $table->text('partido')->nullable();
            $table->text('localidad')->nullable();
            $table->text('barrio')->nullable();
            $table->text('calle')->nullable();
            $table->text('numero')->nullable();
            $table->text('piso')->nullable();
            $table->text('departamento')->nullable();
            $table->text('entreCalle')->nullable();
            $table->text('yCalle')->nullable();
            $table->text('codigoPostal')->nullable();

            // Bancarios
            $table->text('banco')->nullable();
            $table->text('numeroCuenta')->nullable();
            $table->text('dvCuenta')->nullable();
            $table->text('sucursal')->nullable();
            $table->text('dvSucursal')->nullable();
            $table->text('sufijoCuenta')->nullable();
            $table->text('cbu')->nullable();
            $table->text('opcionHaberes')->nullable();

            $table->timestamp('createdAt', 3)->useCurrent();
            $table->timestamp('updatedAt', 3)->useCurrent()->useCurrentOnUpdate();
        });

        // Columnas ENUM nativas de PostgreSQL (ALTER TABLE para usar tipos reales)
        DB::statement('ALTER TABLE "empleados" ADD COLUMN "sexo" "SexoEnum" NULL');
        DB::statement('ALTER TABLE "empleados" ADD COLUMN "estadoCivil" "EstadoCivilEnum" NULL');
        DB::statement('ALTER TABLE "empleados" ADD COLUMN "modalidadContratacion" "ModalidadContratacionEnum" NULL');
        DB::statement('ALTER TABLE "empleados" ADD COLUMN "tipoCuenta" "TipoCuentaEnum" NULL');

        // Foreign keys
        DB::statement('ALTER TABLE "empleados" ADD CONSTRAINT "empleados_sectorId_fkey" FOREIGN KEY ("sectorId") REFERENCES "sectores"("id") ON DELETE RESTRICT ON UPDATE CASCADE');
        DB::statement('ALTER TABLE "empleados" ADD CONSTRAINT "empleados_cargoId_fkey" FOREIGN KEY ("cargoId") REFERENCES "cargos"("id") ON DELETE RESTRICT ON UPDATE CASCADE');
        DB::statement('ALTER TABLE "empleados" ADD CONSTRAINT "empleados_turnoId_fkey" FOREIGN KEY ("turnoId") REFERENCES "turnos"("id") ON DELETE RESTRICT ON UPDATE CASCADE');
        DB::statement('ALTER TABLE "empleados" ADD CONSTRAINT "empleados_objetivoId_fkey" FOREIGN KEY ("objetivoId") REFERENCES "objetivos"("id") ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
        DB::statement('DROP TYPE IF EXISTS "TipoCuentaEnum"');
        DB::statement('DROP TYPE IF EXISTS "ModalidadContratacionEnum"');
        DB::statement('DROP TYPE IF EXISTS "EstadoCivilEnum"');
        DB::statement('DROP TYPE IF EXISTS "SexoEnum"');
    }
};
