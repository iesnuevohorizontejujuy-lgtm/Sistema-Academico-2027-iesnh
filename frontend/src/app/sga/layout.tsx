import type { ReactNode } from 'react';
import { Toaster } from 'sonner';
import { SgaShell } from '@/features/sga-shell/components/sga-shell';
import { apiJson } from '@/lib/api';
import { getSession } from '@/lib/auth';
import { normalizeStudentProfile } from '@/features/student-data/profile';

interface SgaLayoutProps {
  children: ReactNode;
}

export default async function SgaLayout({ children }: SgaLayoutProps) {
  const session = await getSession();

  if (!session || session.role === 'docente' || session.mustChangePassword) {
    return (
      <>
        {children}
        <Toaster richColors position="top-right" />
      </>
    );
  }

  let studentStatus = 'activo';
  try {
    const profile = normalizeStudentProfile(
      await apiJson('/alumno/perfil', { cache: 'no-store' }),
    );
    const status = profile.estado ?? profile.alumno?.estado;
    if (typeof status === 'string' && status.trim()) studentStatus = status.trim().toLowerCase();
  } catch (error) {
    console.error('Error fetching student profile:', error);
  }

  return (
    <>
      <SgaShell
        userName={session.userName}
        role={session.role}
        academicYear={new Date().getFullYear()}
        studentStatus={studentStatus}
      >
        {children}
      </SgaShell>
      <Toaster richColors position="top-right" />
    </>
  );
}
