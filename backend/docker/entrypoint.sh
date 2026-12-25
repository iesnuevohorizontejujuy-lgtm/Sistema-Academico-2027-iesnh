#!/bin/sh
set -e

cd /var/www/html

mkdir -p storage/app/private/actas storage/app/public storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

if [ "${WAIT_FOR_DB:-true}" = "true" ]; then
  echo "Esperando la base de datos..."
  php -r '
  $driver = getenv("DB_CONNECTION") ?: "sqlite";
  if ($driver === "sqlite") {
      exit(0);
  }

  $host = getenv("DB_HOST") ?: "mysql";
  $port = getenv("DB_PORT") ?: "3306";
  $db = getenv("DB_DATABASE") ?: "laravel";
  $user = getenv("DB_USERNAME") ?: "root";
  $pass = getenv("DB_PASSWORD") ?: "";

  $maxAttempts = 30;
  for ($i = 1; $i <= $maxAttempts; $i++) {
      try {
          new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass);
          exit(0);
      } catch (Throwable $e) {
          fwrite(STDERR, "DB no disponible, intento {$i}/{$maxAttempts}\n");
          sleep(2);
      }
  }
  exit(1);
  '
fi

if [ ! -L public/storage ]; then
  php artisan storage:link || true
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
fi

if [ "$#" -gt 0 ]; then
  exec "$@"
fi

nginx -t
exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
