import type { ReactNode } from 'react';
import { Toaster } from 'sonner';
import { SgaShell } from '@/features/sga-shell/components/sga-shell';
import { apiJson } from '@/lib/api';
import { getSession } from '@/lib/auth';
import { normalizeStudentProfile } from '@/features/student-data/profile';

export const dynamic = 'force-dynamic';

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
  let fullName: string | undefined;
  let careerName: string | undefined;
  let dni: string | undefined;
  let email: string | undefined;

  try {
    const profile = normalizeStudentProfile(
      await apiJson('/alumno/perfil', { cache: 'no-store' }),
    );
    const status = profile.estado ?? profile.alumno?.estado;
    if (typeof status === 'string' && status.trim()) studentStatus = status.trim().toLowerCase();
    fullName = profile.nombre_completo;
    careerName = profile.carreras?.[0]?.nombre;
    dni = profile.dni;
    email = profile.email;
  } catch (error) {
    console.error('Error fetching student profile:', error);
  }

  return (
    <>
      <SgaShell
        userName={session.userName}
        fullName={fullName}
        careerName={careerName}
        dni={dni}
        email={email}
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
