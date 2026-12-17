import type { ReactNode } from 'react';
import { SgaShell } from '@/features/sga-shell/components/sga-shell';
import { getSession } from '@/lib/auth';

interface TeacherLayoutProps {
  children: ReactNode;
}

export default async function TeacherLayout({ children }: TeacherLayoutProps) {
  const session = await getSession();

  return (
    <SgaShell
      userName={session?.userName || 'Docente'}
      role={session?.role || 'docente'}
      academicYear={new Date().getFullYear()}
    >
      {children}
    </SgaShell>
  );
}
