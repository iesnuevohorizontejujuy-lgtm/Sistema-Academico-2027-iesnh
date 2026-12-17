import { execFileSync, spawn } from 'node:child_process';
import { writeFileSync } from 'node:fs';
import path from 'node:path';

const frontendDirectory = process.cwd();
const backendDirectory = path.resolve(frontendDirectory, '../backend');
const databasePath = path.join(backendDirectory, 'database', 'e2e.sqlite');
const pidFile = path.join(frontendDirectory, '.e2e-pids.json');
const frontendUrl = process.env.E2E_FRONTEND_URL ?? 'http://127.0.0.1:3001';
const backendUrl = process.env.E2E_BACKEND_URL ?? 'http://127.0.0.1:8010';
const phpBinary = process.env.E2E_PHP_BINARY ?? 'php';
const phpOptions = process.env.E2E_PHP_OPTIONS?.split(' ').filter(Boolean) ?? [];
const backendEnvironment = {
  ...process.env,
  APP_ENV: 'testing',
  APP_DEBUG: 'false',
  APP_KEY: process.env.E2E_APP_KEY ?? 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
  APP_URL: backendUrl,
  FRONTEND_URL: frontendUrl,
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

async function waitUntilAvailable(url: string): Promise<void> {
  const deadline = Date.now() + 120_000;

  while (Date.now() < deadline) {
    try {
      const response = await fetch(url);
      if (response.ok) return;
    } catch {
      // El proceso todavía está iniciando.
    }

    await new Promise((resolve) => setTimeout(resolve, 500));
  }

  throw new Error(`El servidor E2E no respondió a tiempo: ${url}`);
}

export default async function globalSetup(): Promise<void> {
  execFileSync(process.execPath, [path.resolve(frontendDirectory, 'e2e/prepare-backend.mjs')], {
    stdio: 'inherit',
  });

  const backend = spawn(
    phpBinary,
    [
      ...phpOptions,
      '-S',
      `127.0.0.1:${new URL(backendUrl).port || '8010'}`,
      '-t',
      path.join(backendDirectory, 'public'),
      path.resolve(frontendDirectory, 'e2e/laravel-router.php'),
    ],
    {
      cwd: backendDirectory,
      env: backendEnvironment,
      detached: true,
      stdio: 'ignore',
      windowsHide: true,
    },
  );
  const frontend = spawn(
    process.execPath,
    ['node_modules/next/dist/bin/next', 'dev', '--hostname', '127.0.0.1', '--port', '3001'],
    {
      cwd: frontendDirectory,
      env: { ...process.env, BACKEND_URL: `${backendUrl}/api` },
      detached: true,
      stdio: 'ignore',
      windowsHide: true,
    },
  );

  backend.unref();
  frontend.unref();
  writeFileSync(pidFile, JSON.stringify({ backend: backend.pid, frontend: frontend.pid }));

  await Promise.all([
    waitUntilAvailable(`${backendUrl}/up`),
    waitUntilAvailable(frontendUrl),
  ]);
}
