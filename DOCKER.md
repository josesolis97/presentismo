# 🐧 Docker - Presentismo UPSRA

## Arquitectura

```
┌─────────────────────────────────────────────┐
│              TU MÁQUINA HOST                │
│                                             │
│  PostgreSQL (instalado localmente) ◄───────┐│
│                                            ││
│  ┌────────────────────────────┐            ││
│  │  Docker: Laravel App      │────────────┘│
│  │  (PHP 8.4 + artisan)     │   DB_HOST   │
│  │  Puerto: 8000             │             │
│  └────────────────────────────┘            │
│                                            │
│  ┌────────────────────────────┐            │
│  │  Docker: Redis             │            │
│  │  Puerto: 6379              │            │
│  └────────────────────────────┘            │
│                                            │
│  ┌────────────────────────────┐            │
│  │  Docker: Scheduler         │            │
│  │  (corre cada 1 min)        │            │
│  └────────────────────────────┘            │
│                                            │
│  ┌────────────────────────────┐            │
│  │  Docker: Queue Worker      │            │
│  │  (colas de trabajo)        │            │
│  └────────────────────────────┘            │
└─────────────────────────────────────────────┘
```

## Requisitos

- Docker y Docker Compose instalados
- PostgreSQL ejecutándose en tu máquina
- Puerto 8000 disponible (app)
- Puerto 6379 disponible (Redis)

## Configuración del `.env`

Asegúrate de que tu `.env` tenga estas variables para Docker:

```env
# Base de datos PostgreSQL (tu instalación local o servidor)
DB_CONNECTION=pgsql
DB_HOST=traccar-db
DB_PORT=5432
DB_DATABASE=presentismo
DB_USERNAME=postgres
DB_PASSWORD=tu_password
DB_SCHEMA=public

# Redis (en Docker)
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

# Caché y sesiones (se usan en Docker)
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

> **Nota:** `host.docker.internal` permite que el contenedor acceda a servicios de tu máquina host.

## Comandos

### Iniciar todo

```bash
docker compose up -d --build
```

Esto levanta 4 contenedores:
- `presentismo_app` - Laravel con PHP 8.4 (puerto 8000)
- `presentismo_redis` - Redis
- `presentismo_scheduler` - Scheduler de Laravel
- `presentismo_queue` - Worker de colas

### Ver logs

```bash
# Todos los logs
docker compose logs -f

# Solo la app
docker compose logs -f app

# Scheduler
docker compose logs -f scheduler

# Queue
docker compose logs -f queue
```

### Ejecutar migraciones

```bash
# Opción 1: Variable de entorno
docker compose run --rm app php artisan migrate --force

# Opción 2: Al iniciar (una sola vez)
RUN_MIGRATIONS=true docker compose up -d
```

### Ejecutar seeders

```bash
docker compose run --rm app php artisan db:seed --class=RolesPermisosSeeder
docker compose run --rm app php artisan db:seed --class=FeriadosSeeder
```

### Comandos artisan

```bash
# Entrar al contenedor
docker compose exec app bash

# Ejecutar cualquier comando
docker compose exec app php artisan turnos:aplicar
docker compose exec app php artisan config:clear
docker compose exec app php artisan cache:clear
```

### Detener

```bash
# Detener todo
docker compose down

# Detener y eliminar volúmenes (¡cuidado!)
docker compose down -v
```

### Reconstruir

```bash
docker compose up -d --build --no-cache
```

## Contenedores

| Contenedor | Descripción | Puerto |
|------------|-------------|--------|
| `presentismo_app` | Laravel + PHP 8.4 | 8000 |
| `presentismo_redis` | Redis cache | 6379 |
| `presentismo_scheduler` | Ejecuta `schedule:run` cada 1 min | - |
| `presentismo_queue` | Procesa colas de trabajo | - |

## Acceso a la aplicación

Una vez iniciado, accede a:

- **App**: http://localhost:8000
- **Admin**: http://localhost:8000/admin

## Problemas comunes

### PostgreSQL no conecta

1. Verifica que PostgreSQL esté corriendo en `traccar-db`
2. Asegúrate de que `DB_HOST=traccar-db` en el `.env`
3. El contenedor usa DNS `8.8.8.8` y `1.1.1.1` para resolver el hostname

### Puerto en uso

Si el puerto 8000 ya está en uso, cámbialo:

```bash
APP_PORT=8080 docker compose up -d
```

O modifica en tu `.env`:

```env
APP_PORT=8080
```

### Permisos de storage

```bash
docker compose exec app chown -R www-data:www-data /var/www/html/storage
docker compose exec app chmod -R 775 /var/www/html/storage
```

## Desarrollo

Los archivos se montan como volúmenes, así que cualquier cambio en tu código se refleja automáticamente. No necesitas reconstruir a menos que:

- Cambies dependencias en `composer.json`
- Cambies el `Dockerfile`
- Cambies la configuración de Docker

En esos casos:

```bash
docker compose up -d --build
```
