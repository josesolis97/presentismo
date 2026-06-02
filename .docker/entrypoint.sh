#!/bin/bash
set -e

echo "🚀 Iniciando Presentismo..."

# Esperar PostgreSQL
if [ -n "$DB_HOST" ] && [ -n "$DB_PORT" ]; then
  echo "⏳ Esperando PostgreSQL en $DB_HOST:$DB_PORT..."
  while ! nc -z "$DB_HOST" "$DB_PORT" 2>/dev/null; do
    sleep 1
  done
  echo "✅ PostgreSQL lista!"
fi

# Esperar Redis
echo "⏳ Esperando Redis en $REDIS_HOST:${REDIS_PORT:-6379}..."
while ! nc -z "$REDIS_HOST" "${REDIS_PORT:-6379}" 2>/dev/null; do
  sleep 1
done
echo "✅ Redis listo!"

# Generar APP_KEY si no existe
if [ -z "$APP_KEY" ]; then
  echo "🔑 Generando APP_KEY..."
  php artisan key:generate --force
fi

# Publicar assets de Filament
echo "📦 Publicando assets de Filament..."
php artisan filament:assets

# Limpiar caché
echo "🧹 Limpiando caché..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Migraciones si se solicita
if [ "${RUN_MIGRATIONS}" = "true" ]; then
  echo "🗄️ Ejecutando migraciones..."
  php artisan migrate --force
fi

# Seeders si se solicita
if [ "${RUN_SEEDERS}" = "true" ]; then
  echo "🌱 Ejecutando seeders..."
  php artisan db:seed --class=RolesPermisosSeeder
  php artisan db:seed --class=FeriadosSeeder
fi

# Permisos correctos para PHP-FPM (www-data)
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "✅ ¡Aplicación lista!"

exec "$@"
