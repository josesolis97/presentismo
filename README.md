# Sistema de Presentismo — UPSRA

Sistema de gestión de presentismo, turnos y liquidación de horas para empresas de seguridad privada (CCT UPSRA).
Desarrollado con **Laravel 12 + Filament v5 + PostgreSQL**.

---

## Stack tecnológico

| Componente | Versión |
|------------|---------|
| PHP | >= 8.2 |
| Laravel | 12.x |
| Filament | 5.x (panel admin) |
| PostgreSQL | 14+ |
| Livewire | 3.x |
| Alpine.js | 3.x |
| maatwebsite/excel | 3.x |
| PhpSpreadsheet | 5.x |
| Spatie Permission | 7.x |

---

## Instalación

```bash
# 1. Clonar e instalar dependencias
composer install
npm install && npm run build

# 2. Configurar entorno
cp .env.example .env
php artisan key:generate

# 3. Configurar la base de datos en .env
DB_CONNECTION=pgsql
DB_HOST=xxxx
DB_PORT=5xxx
DB_DATABASE=dxx
DB_USERNAME=postgres
DB_PASSWORD=****

APP_TIMEZONE=America/Argentina/Buenos_Aires
APP_LOCALE=es

# 4. Migrar y seedear
php artisan migrate
php artisan db:seed --class=RolesPermisosSeeder
php artisan db:seed --class=FeriadosSeeder

# 5. Levantar servidor
php artisan serve
```

Panel disponible en: `http://localhost:8000/admin`

**Credenciales por defecto:**
- Email: `admin@presentismo.ar`
- Password: `Admin1234!`

---

## Módulos implementados

### 1. Empleados
Gestión completa de personal con 4 pestañas:
- Datos personales (DNI, CUIL, estado civil, sexo)
- Datos laborales (legajo, cargo, sector, turno base, objetivo, convenio CCT)
- Datos de contacto
- Datos bancarios (CBU, IBAN, tipo de cuenta)

### 2. Turnos y Grilla de Programación
- **TurnoResource**: define turnos con nombre, hora entrada/salida, abreviatura, color (hex), tipo (diurno/nocturno/rotativo)
- **Grilla semanal** (`/admin/grilla-turnos`): vista tipo calendario semana a semana. Click en celda para asignar turno a empleado por día
- **ProgramacionTurnoResource**: CRUD completo de programaciones individuales
- Detección automática de feriados en la grilla (resaltado visual)
- Cálculo de horas diurnas (06:00–21:00) y nocturnas (21:00–06:00)
- Feriados: horas pagadas con recargo ×2

### 3. Fichadas (Auditoría append-only)
Sistema de ledger inmutable: ninguna fichada se modifica ni elimina.

- Cada corrección genera un nuevo registro (`estado_registro = activo`) y el anterior pasa a `corregido`
- Acción **Corregir** (reemplaza Editar): requiere motivo obligatorio
- Log completo en tabla `logs_fichajes`: usuario, IP, campo modificado, valor anterior/nuevo
- Tab **Historial** en listado para ver registros corregidos/anulados
- `LogFichadaResource`: panel de auditoría de solo lectura

### 4. Auto-aplicación de Turnos
El comando `turnos:aplicar` crea fichadas automáticamente desde las programaciones:

```bash
# Manual: aplica TODOS los turnos programados para hoy
php artisan turnos:aplicar

# Automático: sólo aplica turnos cuya hora de entrada ya pasó
php artisan turnos:aplicar --auto

# Fecha específica (modo manual)
php artisan turnos:aplicar --fecha=2026-03-15
```

**Scheduler** (corre cada 5 minutos en modo `--auto`):
- Windows (desarrollo): `php artisan schedule:work`
- Windows (producción): Programador de Tareas → ejecuta `php artisan schedule:run` cada 1 minuto
- Linux (producción): agregar al crontab → `* * * * * cd /ruta && php artisan schedule:run >> /dev/null 2>&1`

Las fichadas auto-generadas llevan `observacion = "Auto: dd/mm HH:mm"`. Los operadores pueden corregirlas.

> **⚠️ Comportamiento importante:** el comando en modo `--auto` solo procesa la fecha **actual**. Si el scheduler estuvo caído o falló, las programaciones de días anteriores **no se crean automáticamente**.

**Recuperar un día perdido manualmente:**
```bash
# Reemplazar con la fecha que faltó procesar
php artisan turnos:aplicar --fecha=2026-03-01
```

Esto aplica todos los turnos `estado = 'programado'` de esa fecha, sin importar la hora actual.

### 5. Feriados Argentinos
- Tabla `feriados` con tipos: nacional inamovible, trasladable, no laborable, puente, provincial
- Precargados 2025 y 2026 conforme Ministerio de Trabajo
- `FeriadoService::esFeriado(Carbon $fecha)` usado en toda la app
- `FeriadoResource`: CRUD con búsqueda por año

### 6. Convenios CCT (Motor de Horas Extra)
- `ConvenioResource`: define convenios (UPSRA, Comercio, etc.) con sus reglas de horas extra
- Reglas configurables: tipo de día, franja horaria, umbral de horas, porcentaje de recargo
- `CalculadorHorasService::calcularFranjas()`: calcula horas diurnas y nocturnas de un turno
- Empleados y objetivos pueden tener convenio asignado

### 7. Detalle de Empleado
Página `/admin/detalle-empleado`:
- Autocomplete de empleado
- Navegación mes a mes
- Tabla detallada: fecha, turno, horas reales, horas pagadas (×2 en feriados), estado
- Tarjetas resumen: días asignados, hs reales, hs diurnas/nocturnas, feriados, horas pagadas
- **Exportar Excel** (formato BASE.xlsx): grilla de entrada/salida por día

### 8. Detalle por Objetivo
Página `/admin/detalle-objetivo`:
- Selector de objetivo + navegación mes a mes
- Tabla resumen de todos los empleados del objetivo: hs reales, hs pagadas, feriados, aplicados
- Totales globales del objetivo
- **Exportar Excel** (mismo formato BASE.xlsx con nombre del objetivo como título)

### 9. Ausencias
- `AusenciaResource`: registro de ausencias con tipo (vacaciones, enfermedad, ART, licencias, etc.)
- Rango de fechas (fecha_inicio / fecha_fin)
- Estados: pendiente, aprobada, rechazada
- Las ausencias aparecen en el Excel exportado con etiquetas cortas (vac, enf, art, lcg, etc.)

---

## Estructura de navegación (panel /admin)

```
Dashboard
├── Turnos
│   ├── Grilla de Turnos          ← programación visual semanal
│   ├── Programación de Turnos    ← CRUD de programaciones
│   ├── Detalle de Empleado       ← detalle mensual + export Excel
│   └── Detalle por Objetivo      ← resumen por objetivo + export Excel
├── Presentismo
│   ├── Fichadas                  ← con acción Corregir (ledger)
│   └── Ausencias
├── RRHH
│   ├── Empleados
│   ├── Sectores
│   ├── Cargos
│   └── Turnos (configuración)
├── Configuración
│   ├── Objetivos
│   ├── Convenios (CCT)
│   └── Feriados
└── Auditoría
    └── Log de Fichajes
```

---

## Export Excel (formato BASE.xlsx)

El export genera una grilla con:
- **Título**: nombre del empleado u objetivo + mes/año
- **2 filas por empleado**: entrada y salida (como decimal Excel, formato `h:mm`)
- **Mes dividido en 2 secciones**: días 1-15 y días 16-fin
- **Feriados**: celda en rojo
- **Ausencias**: etiqueta corta en púrpura (vac, enf, art, lcg, lsg, aj, ai, per, due, mat)
- **Domingos**: nombre del día en rojo

---

## Roles y Permisos (Spatie Permission)

| Rol | Acceso |
|-----|--------|
| `super_admin` | Todo el panel |
| `rrhh` | Empleados, ausencias, fichadas, reportes |
| `supervisor` | Grilla turnos, detalle empleado/objetivo |
| `operador` | Fichadas (solo corrección) |

---

## Comandos útiles

```bash
# Migraciones
php artisan migrate
php artisan migrate:rollback

# Seeds
php artisan db:seed --class=RolesPermisosSeeder
php artisan db:seed --class=FeriadosSeeder

# Turnos
php artisan turnos:aplicar                    # aplica todos los de hoy
php artisan turnos:aplicar --auto             # sólo los ya iniciados
php artisan turnos:aplicar --fecha=2026-03-01 # fecha específica

# Scheduler (desarrollo Windows)
php artisan schedule:work

# Cache
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

---

## Variables de entorno clave

```env
APP_NAME="Presentismo UPSRA"
APP_ENV=local
APP_TIMEZONE=America/Argentina/Buenos_Aires
APP_LOCALE=es
APP_FAKER_LOCALE=es_AR

DB_CONNECTION=pgsql
DB_HOST=2xxxx
DB_PORT=5xx
DB_DATABASE=dxxx
DB_USERNAME=pxxx
```
php artisan turnos:importar-excel
# o un archivo específico:
php artisan turnos:importar-excel --archivo="BASE.xlsx"

---

## API Móvil (Fichaje desde App)

REST API para que los empleados fichen entrada/salida desde la app móvil escaneando un QR dinámico.

### Stack
- **Auth**: Laravel Sanctum con guard `empleado` separado del panel
- **QR**: HMAC-SHA256, rota cada 5 minutos por objetivo
- **App**: Flutter (cliente móvil)

### Variable de entorno requerida

```env
QR_SECRET_KEY=<cadena aleatoria de 64 chars>
# Generar con: php artisan tinker --execute="echo bin2hex(random_bytes(32));"
```

### Configurar PIN a un empleado

Desde el panel: **RRHH → Empleados → Editar empleado → Datos Personales → PIN App Móvil**

El campo acepta 4–6 dígitos. Dejarlo vacío no sobreescribe el PIN existente.

### Ver QR de un objetivo

Desde el panel: **Configuración → Objetivos → fila del objetivo → botón "Ver QR"**

El QR se regenera automáticamente. Expira cada 5 minutos.

### Base URL

```
https://adm.castecnologia.com.ar/api/v1
```

### Endpoints

| Método | Endpoint | Auth | Descripción |
|--------|----------|------|-------------|
| POST | `/auth/login` | — | Login con legajo + PIN |
| POST | `/auth/logout` | Bearer | Cerrar sesión |
| GET | `/me` | Bearer | Datos del empleado autenticado |
| GET | `/turno/hoy` | Bearer | Turno programado del día |
| GET | `/fichadas` | Bearer | Historial de fichadas |
| POST | `/fichadas` | Bearer | Registrar fichada via QR |

### Autenticación

**Login:**
```json
POST /api/v1/auth/login
{
  "legajo": "1234",
  "pin": "1234"
}
```

**Respuesta:**
```json
{
  "success": true,
  "data": {
    "token": "1|abc...xyz",
    "token_type": "Bearer",
    "empleado": { "id": 42, "legajo": "1234", "nombre": "Juan", "apellido": "PEREZ" }
  }
}
```

Todos los requests siguientes llevan el header: `Authorization: Bearer {token}`

### Registrar fichada

```json
POST /api/v1/fichadas
Authorization: Bearer {token}
{
  "qr_token": "{\"objetivo_id\":5,\"bucket\":345678,\"hash\":\"abc123...\"}"
}
```

**Respuesta entrada (201):**
```json
{
  "success": true,
  "data": { "tipo": "entrada", "fichada": { "hora_entrada": "07:03:00", "hora_salida": null } }
}
```

**Respuesta salida (200):**
```json
{
  "success": true,
  "data": { "tipo": "salida", "fichada": { "hora_entrada": "07:03:00", "hora_salida": "15:08:00" } }
}
```

### Códigos de error

| Código | Causa |
|--------|-------|
| 401 | Sin token o token inválido / credenciales incorrectas |
| 403 | Empleado inactivo |
| 409 | Ya se registró entrada y salida hoy |
| 422 | QR inválido, expirado o malformado |
| 429 | Rate limit: 5 intentos/min en login, 3/min en fichada |

### Rate limits

- `POST /auth/login`: 5 intentos por minuto por IP
- `POST /fichadas`: 3 intentos por minuto por empleado

### Dependencias Flutter sugeridas

```yaml
# pubspec.yaml
dependencies:
  dio: ^5.x               # cliente HTTP
  flutter_secure_storage: ^9.x   # almacenar token de forma segura
  mobile_scanner: ^5.x    # lector de QR con la cámara
```
