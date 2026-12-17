import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync, unlinkSync } from 'node:fs';
import path from 'node:path';

export default function globalTeardown(): void {
  const pidFile = path.join(process.cwd(), '.e2e-pids.json');
  const pids = new Set<number>();

  if (existsSync(pidFile)) {
    for (const pid of Object.values(JSON.parse(readFileSync(pidFile, 'utf8')) as Record<string, number>)) {
      pids.add(pid);
    }
  }

  if (process.platform === 'win32') {
    const netstat = spawnSync('netstat', ['-ano'], { encoding: 'utf8' });

    for (const line of netstat.stdout?.split(/\r?\n/) ?? []) {
      const match = line.match(/^\s*TCP\s+\S+:(?:3001|8010)\s+\S+\s+LISTENING\s+(\d+)\s*$/i);
      if (match?.[1]) pids.add(Number(match[1]));
    }
  }

  for (const pid of pids) {
    if (!Number.isInteger(pid) || pid <= 0 || pid === process.pid) continue;

    try {
      process.kill(process.platform === 'win32' ? pid : -pid, 'SIGTERM');
    } catch {
      // El proceso ya terminó.
    }
  }

  if (existsSync(pidFile)) unlinkSync(pidFile);
}
