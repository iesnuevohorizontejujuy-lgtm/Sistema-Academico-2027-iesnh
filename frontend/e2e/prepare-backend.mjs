import { closeSync, existsSync, openSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import path from 'node:path';
import process from 'node:process';
import { fileURLToPath } from 'node:url';

const currentDirectory = path.dirname(fileURLToPath(import.meta.url));
const backendDirectory = path.resolve(currentDirectory, '../../backend');
const databasePath = path.join(backendDirectory, 'database', 'e2e.sqlite');
const phpBinary = process.env.E2E_PHP_BINARY ?? 'php';
const phpOptions = process.env.E2E_PHP_OPTIONS?.split(' ').filter(Boolean) ?? [];
const backendPort = new URL(process.env.E2E_BACKEND_URL ?? 'http://127.0.0.1:8010').port || '8010';
const environment = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_KEY: process.env.E2E_APP_KEY ?? 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
  APP_URL: `http://127.0.0.1:${backendPort}`,
  FRONTEND_URL: process.env.E2E_FRONTEND_URL ?? 'http://127.0.0.1:3001',
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: databasePath,
  DB_FOREIGN_KEYS: 'true',
  CACHE_STORE: 'array',
  SESSION_DRIVER: 'array',
  QUEUE_CONNECTION: 'sync',
  MAIL_MAILER: 'array',
  LOG_CHANNEL: 'stderr',
  MERCADOPAGO_ACCESS_TOKEN: '',
};

if (!existsSync(databasePath)) {
  closeSync(openSync(databasePath, 'w'));
}

function runArtisan(argumentsList) {
  const result = spawnSync(
    phpBinary,
    [...phpOptions, 'artisan', ...argumentsList],
    { cwd: backendDirectory, env: environment, stdio: 'inherit' },
  );

  if (result.error) throw result.error;
  if (result.status !== 0) process.exit(result.status ?? 1);
}

runArtisan(['migrate:fresh', '--force']);
runArtisan(['db:seed', '--class=Database\\Seeders\\E2ePortalSimulationSeeder', '--force']);
