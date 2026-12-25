import type { ReactNode } from 'react';

export default function SgaTemplate({ children }: { children: ReactNode }) {
  return <div className="sga-route-enter">{children}</div>;
}
