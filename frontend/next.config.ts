import type { NextConfig } from "next";

type ImageRemotePattern = Extract<
  NonNullable<NonNullable<NextConfig['images']>['remotePatterns']>[number],
  { hostname: string }
>;

const defaultRemotePatterns: ImageRemotePattern[] = [
  {
    protocol: 'http',
    hostname: '127.0.0.1',
    port: '8000',
    pathname: '/storage/**',
  },
  {
    protocol: 'http',
    hostname: 'localhost',
    port: '8000',
    pathname: '/storage/**',
  },
];

function resolveEnvRemotePattern(): ImageRemotePattern | null {
  const rawUrl = (process.env.BACKEND_URL || process.env.NEXT_PUBLIC_API_URL || '').trim();
  if (!rawUrl) return null;

  try {
    const parsed = new URL(rawUrl);
    if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') return null;

    const protocol = parsed.protocol === 'https:' ? 'https' : 'http';
    const hostname = parsed.hostname;
    const port = parsed.port;

    const alreadyIncluded = defaultRemotePatterns.some(
      (pattern) =>
        pattern.protocol === protocol &&
        pattern.hostname === hostname &&
        (pattern.port ?? '') === port,
    );
    if (alreadyIncluded) return null;

    return {
      protocol,
      hostname,
      ...(port ? { port } : {}),
      pathname: '/storage/**',
    };
  } catch {
    return null;
  }
}

const envRemotePattern = resolveEnvRemotePattern();
const remotePatterns: ImageRemotePattern[] = envRemotePattern
  ? [...defaultRemotePatterns, envRemotePattern]
  : defaultRemotePatterns;

const nextConfig: NextConfig = {
  output: 'standalone',
  async redirects() {
    return [
      {
        source: '/campus',
        destination: '/sga',
        permanent: false,
      },
      {
        source: '/campus/:path*',
        destination: '/sga/:path*',
        permanent: false,
      },
    ];
  },
  images: {
    remotePatterns,
  },
};

export default nextConfig;
