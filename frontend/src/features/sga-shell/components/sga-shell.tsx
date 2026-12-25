'use client';

import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import type { MouseEvent as ReactMouseEvent, ReactNode } from 'react';
import Image from 'next/image';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useTheme } from 'next-themes';
import {
  AlertTriangle,
  Archive,
  Award,
  Bell,
  BellRing,
  BookOpen,
  CalendarDays,
  CheckCircle,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ClipboardCheck,
  ClipboardList,
  FileText,
  FolderOpen,
  GraduationCap,
  HeartHandshake,
  History,
  Home,
  Info,
  LogOut,
  Menu,
  Moon,
  MoreVertical,
  PanelLeft,
  ReceiptText,
  Settings,
  Sun,
  UserRound,
  X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { logoutAction } from '@/app/sga/actions';
import { fetchDocenteMaterias } from '@/app/sga/docente/actions';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  Sheet,
  SheetClose,
  SheetContent,
  SheetDescription,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from '@/components/ui/sheet';
import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/components/ui/tooltip';
import { useMounted } from '@/hooks/use-mounted';
import { cn } from '@/lib/utils';
import {
  eliminarNotificacionAction,
  getNotificacionesAction,
  marcarTodasComoLeidasAction,
} from '../actions/sga-actions';
import type { SgaNotification } from '../actions/sga-actions';

export interface SgaShellProps {
  userName: string;
  fullName?: string;
  careerName?: string;
  dni?: string;
  email?: string;
  role: string;
  academicYear: number;
  studentStatus?: string;
  children?: ReactNode;
}

interface NavigationItem {
  label: string;
  shortLabel?: string;
  href: string;
  matchHref?: string;
  icon: LucideIcon;
  hideForGraduate?: boolean;
  exact?: boolean;
}

interface TeacherSubject {
  id: string | number;
  nombre: string;
  cerrada?: boolean;
  ciclo_lectivo?: string | number | null;
}

const SIDEBAR_STORAGE_KEY = 'sga-sidebar-collapsed';

const studentPrimaryNav: NavigationItem[] = [
  { label: 'Cursado', shortLabel: 'Inicio', href: '/sga/dashboard', icon: GraduationCap },
  { label: 'Exámenes', shortLabel: 'Mesas', href: '/sga/mesas', icon: ClipboardCheck, hideForGraduate: true },
  { label: 'Inscripción a materias', shortLabel: 'Materias', href: '/sga/materias', icon: BookOpen, hideForGraduate: true },
  { label: 'Pagos', shortLabel: 'Pagos', href: '/sga/comprobantes', icon: ReceiptText },
  { label: 'En curso', shortLabel: 'En curso', href: '/sga/cursos', icon: CalendarDays, hideForGraduate: true },
  { label: 'Historial', shortLabel: 'Historial', href: '/sga/situacion-academica', icon: History },
  { label: 'Gestiones', shortLabel: 'Trámites', href: '/sga/tramites', icon: HeartHandshake },
  { label: 'Certificados', shortLabel: 'Certificados', href: '/sga/certificados', icon: Award },
];

const studentMobileBottomNav: NavigationItem[] = [
  { label: 'Inicio', href: '/sga/dashboard', icon: GraduationCap },
  { label: 'Materias', href: '/sga/materias', icon: BookOpen, hideForGraduate: true },
  { label: 'Mesas', href: '/sga/mesas', icon: ClipboardCheck, hideForGraduate: true },
  { label: 'Pagos', href: '/sga/comprobantes', icon: ReceiptText },
  { label: 'Trámites', href: '/sga/tramites', icon: HeartHandshake },
];

const teacherNavigation: NavigationItem[] = [
  { label: 'Panel docente', href: '/sga/docente/dashboard', icon: Home },
  { label: 'Mesas', href: '/sga/docente/mesas', icon: FileText },
];

const subjectActions = [
  { label: 'Notas finales', segment: 'notas', icon: ClipboardList },
] as const;

const notificationDateFormatter = new Intl.DateTimeFormat('es-AR', {
  day: '2-digit',
  month: 'short',
  hour: '2-digit',
  minute: '2-digit',
});

function subscribeSidebarStorage(callback: () => void) {
  if (typeof window === 'undefined') return () => undefined;
  const handler = (event: StorageEvent) => {
    if (event.key === SIDEBAR_STORAGE_KEY) callback();
  };
  const customHandler = () => callback();
  window.addEventListener('storage', handler);
  window.addEventListener('sga-sidebar-toggle', customHandler);
  return () => {
    window.removeEventListener('storage', handler);
    window.removeEventListener('sga-sidebar-toggle', customHandler);
  };
}

function getSidebarCollapsedSnapshot(): boolean {
  try {
    return window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
  } catch {
    return false;
  }
}

function isRouteActive(pathname: string, href: string) {
  const baseHref = href.split('?')[0];
  return pathname === baseHref || pathname.startsWith(`${baseHref}/`);
}

function getSectionLabel(pathname: string, isTeacher: boolean): string {
  if (pathname.startsWith('/sga/docente/materia/')) {
    if (pathname.endsWith('/notas')) return 'Planilla de notas';
    if (pathname.endsWith('/tps')) return 'Trabajos prácticos';
    if (pathname.endsWith('/asistencia')) return 'Planilla de asistencia';
    return 'Gestión de materia';
  }
  if (pathname.startsWith('/sga/docente/configuracion/')) return 'Criterios de evaluación';
  if (pathname.startsWith('/sga/docente/mesas/')) return 'Acta de examen';
  if (pathname.startsWith('/sga/docente/perfil') || pathname.startsWith('/sga/perfil')) return 'Mi perfil';
  if (pathname.startsWith('/sga/materias/inscriptas')) return 'Inscripción a materias';
  if (pathname.startsWith('/sga/materias')) return 'Inscripción a materias';
  if (pathname.startsWith('/sga/mesas')) return 'Exámenes';
  if (pathname.startsWith('/sga/comprobantes')) return 'Pagos y comprobantes';
  if (pathname.startsWith('/sga/certificados')) return 'Certificados';
  if (pathname.startsWith('/sga/tramites') || pathname.startsWith('/sga/beneficios')) return 'Mis gestiones';
  if (pathname.startsWith('/sga/situacion-academica')) return 'Historial académico';
  if (pathname.startsWith('/sga/cursos')) return 'Materias en curso';
  if (pathname === '/sga/dashboard' || pathname.startsWith('/sga/dashboard/')) return 'Cursado';

  const items = isTeacher ? teacherNavigation : studentPrimaryNav;
  const match = items.find((item) => isRouteActive(pathname, item.href));
  if (match) return match.label;
  return isTeacher ? 'Panel docente' : 'Panel del Alumno';
}

function extractFirstName(fullName?: string, fallback?: string): string {
  const source = (fullName || fallback || '').trim();
  if (!source) return 'Cuenta';
  // If format is "Apellido, Nombre", return first given name.
  if (source.includes(',')) {
    const afterComma = source.split(',')[1]?.trim();
    if (afterComma) return afterComma.split(/\s+/)[0];
  }
  return source.split(/\s+/)[0];
}

function extractInitials(fullName?: string, fallback?: string, isTeacher?: boolean): string {
  const source = (fullName || fallback || '').trim();
  if (!source) return isTeacher ? 'DO' : 'AL';
  const cleaned = source.replaceAll(',', ' ');
  const parts = cleaned.split(/\s+/).filter(Boolean);
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
  }
  return cleaned.slice(0, 2).toUpperCase();
}

function NotificationIcon({ type }: { type?: string }) {
  if (type === 'success') return <CheckCircle aria-hidden="true" className="size-5 shrink-0 text-success" />;
  if (type === 'warning') return <AlertTriangle aria-hidden="true" className="size-5 shrink-0 text-warning" />;
  return <Info aria-hidden="true" className="size-5 shrink-0 text-secondary" />;
}

function SidebarNavItem({
  item,
  pathname,
  collapsed,
  onNavigate,
}: {
  item: NavigationItem;
  pathname: string;
  collapsed: boolean;
  onNavigate?: () => void;
}) {
  const baseHref = item.href.split('?')[0];
  const active = item.matchHref
    ? isRouteActive(pathname, item.matchHref)
    : item.exact
      ? pathname === baseHref
      : !item.href.includes('?') && isRouteActive(pathname, item.href);
  const Icon = item.icon;

  const linkNode = (
    <Link
      href={item.href}
      onClick={onNavigate}
      aria-current={active ? 'page' : undefined}
      className={cn(
        'flex h-10 items-center gap-3.5 rounded-xl px-3 text-sm transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
        collapsed && 'justify-center px-0',
        active
          ? collapsed
            ? 'bg-secondary-container/15 font-semibold text-secondary dark:bg-primary-container dark:text-on-primary-container'
            : 'border-l-4 border-secondary bg-secondary-container/15 pl-2.5 font-semibold text-secondary dark:bg-primary-container dark:text-on-primary-container'
          : 'font-normal text-sidebar-foreground hover:bg-muted',
      )}
    >
      <Icon
        aria-hidden="true"
        className={cn(
          'size-[18px] shrink-0 stroke-[1.8]',
          active ? 'text-secondary dark:text-on-primary-container' : 'text-muted-foreground',
        )}
      />
      {!collapsed && <span className="min-w-0 flex-1 truncate">{item.label}</span>}
    </Link>
  );

  return (
    <div className="px-2">
      {collapsed ? (
        <Tooltip>
          <TooltipTrigger asChild>{linkNode}</TooltipTrigger>
          <TooltipContent side="right" sideOffset={10}>
            {item.label}
          </TooltipContent>
        </Tooltip>
      ) : (
        linkNode
      )}
    </div>
  );
}

export function SgaShell({
  userName,
  fullName,
  careerName,
  dni,
  email,
  role,
  academicYear,
  studentStatus = 'activo',
  children,
}: SgaShellProps) {
  const pathname = usePathname();
  const { theme, setTheme } = useTheme();
  const mounted = useMounted();
  const isTeacher = role === 'docente';

  const collapsed = useSyncExternalStore(
    subscribeSidebarStorage,
    getSidebarCollapsedSnapshot,
    () => false,
  );
  const [notifications, setNotifications] = useState<SgaNotification[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [teacherSubjects, setTeacherSubjects] = useState<TeacherSubject[]>([]);
  const [loadingSubjects, setLoadingSubjects] = useState(isTeacher);

  const isSubjectsRoute =
    pathname.startsWith('/sga/docente/materia') || pathname.startsWith('/sga/docente/configuracion');

  const routeSubjectId = isSubjectsRoute ? pathname.split('/')[4] ?? null : null;
  const [subjectsExpandedOverride, setSubjectsExpandedOverride] = useState<boolean | null>(null);
  const [historyExpanded, setHistoryExpanded] = useState(false);
  const [openSubjectIdOverride, setOpenSubjectIdOverride] = useState<string | null>(null);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const subjectsExpanded = subjectsExpandedOverride ?? isSubjectsRoute;
  const openSubjectId = openSubjectIdOverride ?? routeSubjectId;

  const hasLoadedNotifications = useRef(false);

  const toggleCollapsed = () => {
    try {
      window.localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '0' : '1');
      window.dispatchEvent(new Event('sga-sidebar-toggle'));
    } catch {
      // Ignore storage access errors.
    }
  };

  const isGraduate = studentStatus.trim().toLowerCase() === 'egresado';
  const dashboardLink = isTeacher ? '/sga/docente/dashboard' : '/sga/dashboard';
  const profileLink = isTeacher ? '/sga/docente/perfil' : '/sga/perfil';
  const displayName = fullName || userName || (isTeacher ? 'Docente' : 'Alumno');
  const firstName = extractFirstName(fullName, userName || (isTeacher ? 'Docente' : 'Alumno'));
  const initials = extractInitials(fullName, userName, isTeacher);

  const primaryNav = isTeacher
    ? teacherNavigation
    : studentPrimaryNav.filter((item) => !isGraduate || !item.hideForGraduate);
  const profileNavItem: NavigationItem = { label: 'Mi perfil', href: profileLink, icon: UserRound };
  const mobileBottomItems = studentMobileBottomNav.filter((item) => !isGraduate || !item.hideForGraduate);

  useEffect(() => {
    if (hasLoadedNotifications.current) return;
    hasLoadedNotifications.current = true;
    void getNotificacionesAction().then((data) => {
      setNotifications(data);
      setUnreadCount(data.filter((notification) => !notification.read_at).length);
    });
  }, []);

  useEffect(() => {
    if (!isTeacher) return;
    void fetchDocenteMaterias()
      .then((raw: unknown) => {
        const items = Array.isArray(raw)
          ? raw
          : raw && typeof raw === 'object' && Array.isArray((raw as { cursos?: unknown }).cursos)
            ? (raw as { cursos: unknown[] }).cursos
            : [];
        const list: TeacherSubject[] = items.flatMap((entry) => {
          if (!entry || typeof entry !== 'object') return [];
          const rec = entry as Record<string, unknown>;
          const id = (rec.clase_id ?? rec.id) as string | number | undefined;
          const nombre = typeof rec.materia === 'string'
            ? rec.materia
            : typeof rec.nombre === 'string'
              ? rec.nombre
              : '';
          if (id === undefined || !nombre) return [];
          return [
            {
              id,
              nombre,
              cerrada: Boolean(rec.planilla_cerrada ?? rec.cerrada),
              ciclo_lectivo: (rec.ciclo_lectivo as string | number | null | undefined) ?? null,
            },
          ];
        });
        setTeacherSubjects(list);
      })
      .catch(() => setTeacherSubjects([]))
      .finally(() => setLoadingSubjects(false));
  }, [isTeacher]);

  const handleNotificationsOpen = (open: boolean) => {
    if (!open || unreadCount === 0) return;
    setUnreadCount(0);
    setNotifications((current) =>
      current.map((notification) => ({
        ...notification,
        read_at: notification.read_at || new Date().toISOString(),
      })),
    );
    void marcarTodasComoLeidasAction();
  };

  const deleteNotification = (id: string | number, event: ReactMouseEvent<HTMLButtonElement>) => {
    event.stopPropagation();
    setNotifications((current) => current.filter((notification) => notification.id !== id));
    void eliminarNotificacionAction(id);
  };

  const activeSubjects = teacherSubjects.filter((subject) => !subject.cerrada);
  const archivedSubjects = teacherSubjects.filter((subject) => subject.cerrada);
  const sectionLabel = getSectionLabel(pathname, isTeacher);
  const isStudentHome = !isTeacher && (pathname === '/sga/dashboard' || pathname.startsWith('/sga/dashboard/'));
  const todayFormatted = new Intl.DateTimeFormat('es-AR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(new Date());

  const renderTeacherSubjectsBlock = (isCompact: boolean, onNavigate?: () => void) => {
    if (!isTeacher) return null;

    if (isCompact) {
      return (
        <div className="px-2">
          <DropdownMenu>
            <Tooltip>
              <TooltipTrigger asChild>
                <DropdownMenuTrigger asChild>
                  <button
                    type="button"
                    aria-label="Materias"
                    className={cn(
                      'flex h-10 w-full items-center justify-center rounded-xl text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                      isSubjectsRoute
                        ? 'bg-sidebar-active font-semibold text-sidebar-active-foreground'
                        : 'font-normal text-sidebar-foreground hover:bg-muted',
                    )}
                  >
                    <BookOpen
                      aria-hidden="true"
                      className={cn(
                        'size-[18px] stroke-[1.8]',
                        isSubjectsRoute ? 'text-sidebar-active-foreground' : 'text-muted-foreground',
                      )}
                    />
                  </button>
                </DropdownMenuTrigger>
              </TooltipTrigger>
              <TooltipContent side="right" sideOffset={10}>
                Materias
              </TooltipContent>
            </Tooltip>
            <DropdownMenuContent side="right" align="start" sideOffset={10} className="max-h-[75vh] w-80 overflow-y-auto overscroll-contain">
              <DropdownMenuLabel>Materias activas</DropdownMenuLabel>
              {loadingSubjects ? <DropdownMenuItem disabled>Cargando…</DropdownMenuItem> : null}
              {!loadingSubjects && activeSubjects.length === 0 ? (
                <DropdownMenuItem disabled>Sin materias activas</DropdownMenuItem>
              ) : null}
              {activeSubjects.map((subject) => (
                <DropdownMenuGroup key={subject.id}>
                  <DropdownMenuLabel className="truncate text-xs text-muted-foreground">
                    {subject.nombre}
                  </DropdownMenuLabel>
                  {subjectActions.map(({ label, segment, icon: Icon }) => (
                    <DropdownMenuItem key={segment} asChild>
                      <Link href={`/sga/docente/materia/${subject.id}/${segment}`}>
                        <Icon aria-hidden="true" />
                        {label}
                      </Link>
                    </DropdownMenuItem>
                  ))}
                  <DropdownMenuSeparator />
                </DropdownMenuGroup>
              ))}
              {archivedSubjects.length > 0 ? (
                <>
                  <DropdownMenuLabel>Historial</DropdownMenuLabel>
                  {archivedSubjects.map((subject) => (
                    <DropdownMenuItem key={subject.id} asChild>
                      <Link href={`/sga/docente/materia/${subject.id}/notas`}>
                        <BookOpen aria-hidden="true" />
                        <span className="min-w-0 flex-1 truncate">{subject.nombre}</span>
                        <span className="font-mono text-xs tabular-nums text-muted-foreground">
                          {subject.ciclo_lectivo || ''}
                        </span>
                      </Link>
                    </DropdownMenuItem>
                  ))}
                </>
              ) : null}
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      );
    }

    return (
      <div className="space-y-0.5">
        <div className="px-2">
          <button
            type="button"
            onClick={() => setSubjectsExpandedOverride(!(subjectsExpandedOverride ?? isSubjectsRoute))}
            aria-expanded={subjectsExpanded}
            className={cn(
              'flex h-10 w-full items-center gap-3 rounded-xl px-3 text-left text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              isSubjectsRoute
                ? 'bg-sidebar-active font-semibold text-sidebar-active-foreground'
                : 'font-normal text-sidebar-foreground hover:bg-muted',
            )}
          >
            <BookOpen
              aria-hidden="true"
              className={cn(
                'size-[18px] shrink-0 stroke-[1.8]',
                isSubjectsRoute ? 'text-sidebar-active-foreground' : 'text-muted-foreground',
              )}
            />
            <span className="min-w-0 flex-1 truncate">Materias</span>
            {subjectsExpanded ? (
              <ChevronDown aria-hidden="true" className="size-4 shrink-0 opacity-65" />
            ) : (
              <ChevronRight aria-hidden="true" className="size-4 shrink-0 opacity-65" />
            )}
          </button>
        </div>

        {subjectsExpanded && (
          <div className="space-y-0.5 px-2">
            {loadingSubjects ? (
              <p className="px-3 py-2 text-xs text-muted-foreground">Cargando materias…</p>
            ) : activeSubjects.length === 0 ? (
              <p className="px-3 py-2 text-xs text-muted-foreground">Sin materias activas</p>
            ) : (
              activeSubjects.map((subject) => {
                const sid = String(subject.id);
                const subjectActive =
                  pathname.startsWith(`/sga/docente/materia/${sid}/`) ||
                  pathname.startsWith(`/sga/docente/configuracion/${sid}`);
                const isOpen = openSubjectId === sid || (openSubjectId === null && activeSubjects.length === 1);

                return (
                  <div key={subject.id} className="space-y-0.5">
                    <button
                      type="button"
                      onClick={() => setOpenSubjectIdOverride((cur) => ((cur ?? routeSubjectId) === sid ? '' : sid))}
                      aria-expanded={isOpen}
                      className={cn(
                        'flex h-9 w-full items-center justify-between gap-2 rounded-xl pl-9 pr-3 text-left text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        subjectActive
                          ? 'bg-secondary-container/15 font-semibold text-secondary'
                          : 'text-sidebar-foreground/85 hover:bg-muted hover:text-sidebar-foreground',
                      )}
                      title={subject.nombre}
                    >
                      <span className="min-w-0 flex-1 truncate">{subject.nombre}</span>
                      {isOpen ? (
                        <ChevronDown aria-hidden="true" className="size-3.5 shrink-0 opacity-60" />
                      ) : (
                        <ChevronRight aria-hidden="true" className="size-3.5 shrink-0 opacity-60" />
                      )}
                    </button>

                    {isOpen && (
                      <div className="space-y-0.5">
                        {subjectActions.map(({ label, segment, icon: Icon }) => {
                          const href = `/sga/docente/materia/${subject.id}/${segment}`;
                          const active = isRouteActive(pathname, href);
                          return (
                            <Link
                              key={segment}
                              href={href}
                              onClick={onNavigate}
                              aria-current={active ? 'page' : undefined}
                              className={cn(
                                'flex h-8.5 items-center gap-2 rounded-xl pl-11 pr-3 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                active
                                  ? 'bg-sidebar-active font-semibold text-sidebar-active-foreground'
                                  : 'text-muted-foreground hover:bg-muted hover:text-sidebar-foreground',
                              )}
                            >
                              <Icon aria-hidden="true" className="size-3.5 shrink-0" />
                              <span className="truncate">{label}</span>
                            </Link>
                          );
                        })}
                      </div>
                    )}
                  </div>
                );
              })
            )}

            {archivedSubjects.length > 0 && (
              <div className="pt-1">
                <button
                  type="button"
                  onClick={() => setHistoryExpanded((prev) => !prev)}
                  aria-expanded={historyExpanded}
                  className="flex h-8.5 w-full items-center justify-between gap-2 rounded-xl pl-9 pr-3 text-left text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-sidebar-foreground"
                >
                  <span className="flex items-center gap-2">
                    <Archive aria-hidden="true" className="size-3.5" />
                    Historial ({archivedSubjects.length})
                  </span>
                  {historyExpanded ? (
                    <ChevronDown aria-hidden="true" className="size-3.5 shrink-0" />
                  ) : (
                    <ChevronRight aria-hidden="true" className="size-3.5 shrink-0" />
                  )}
                </button>
                {historyExpanded && (
                  <div className="mt-0.5 space-y-0.5">
                    {archivedSubjects.map((subject) => {
                      const href = `/sga/docente/materia/${subject.id}/notas`;
                      return (
                        <Link
                          key={subject.id}
                          href={href}
                          onClick={onNavigate}
                          className={cn(
                            'flex h-8.5 items-center justify-between gap-2 rounded-xl pl-11 pr-3 text-xs transition-colors',
                            isRouteActive(pathname, href)
                              ? 'bg-sidebar-active font-semibold text-sidebar-active-foreground'
                              : 'text-muted-foreground hover:bg-muted hover:text-sidebar-foreground',
                          )}
                          title={subject.nombre}
                        >
                          <span className="min-w-0 flex-1 truncate">{subject.nombre}</span>
                          {subject.ciclo_lectivo ? (
                            <span className="font-mono text-[11px] tabular-nums opacity-70">{subject.ciclo_lectivo}</span>
                          ) : null}
                        </Link>
                      );
                    })}
                  </div>
                )}
              </div>
            )}
          </div>
        )}
      </div>
    );
  };

  const renderLogoutButton = (isCompact: boolean) => {
    const btn = (
      <button
        type="button"
        onClick={() => void logoutAction()}
        className={cn(
          'flex h-10 w-full items-center gap-3.5 rounded-xl px-3 text-sm font-normal text-sidebar-foreground transition-colors hover:bg-muted hover:text-destructive focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
          isCompact && 'justify-center px-0',
        )}
      >
        <LogOut aria-hidden="true" className="size-[18px] shrink-0 stroke-[1.8] text-muted-foreground" />
        {!isCompact && <span className="min-w-0 flex-1 truncate text-left">Cerrar sesión</span>}
      </button>
    );

    return isCompact ? (
      <Tooltip>
        <TooltipTrigger asChild>{btn}</TooltipTrigger>
        <TooltipContent side="right" sideOffset={10}>
          Cerrar sesión
        </TooltipContent>
      </Tooltip>
    ) : (
      btn
    );
  };

  return (
    <TooltipProvider>
      <div className="flex min-h-screen bg-background">
        {/* Desktop Sidebar: Narrow Siglo 21 Icon Rail for Students / Collapsible 240px Tree Sidebar for Teachers */}
        {isTeacher ? (
          <aside
            aria-label="Navegación lateral"
            className={cn(
              'sticky top-0 hidden h-screen shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-[width] duration-200 lg:flex',
              collapsed ? 'w-[72px]' : 'w-60',
            )}
          >
            {/* Brand + Collapse */}
            <div
              className={cn(
                'flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border px-4',
                collapsed ? 'justify-center' : 'justify-between',
              )}
            >
              {!collapsed && (
                <Link
                  href={dashboardLink}
                  className="flex min-w-0 items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                  translate="no"
                >
                  <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-card p-0.5 shadow-2xs ring-1 ring-border">
                    <Image src="/IsnhLogo.png" width={36} height={36} alt="Emblema institucional IESNH" className="object-contain" priority />
                  </span>
                  <span className="font-display text-lg leading-tight text-primary">IESNH</span>
                </Link>
              )}

              <Tooltip>
                <TooltipTrigger asChild>
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    onClick={toggleCollapsed}
                    aria-label={collapsed ? 'Expandir barra lateral' : 'Contraer barra lateral'}
                    className="rounded-lg text-muted-foreground hover:bg-muted hover:text-foreground"
                  >
                    <PanelLeft aria-hidden="true" className="size-[18px] stroke-[1.75]" />
                  </Button>
                </TooltipTrigger>
                <TooltipContent side="right" sideOffset={8}>
                  {collapsed ? 'Expandir menú' : 'Contraer menú'}
                </TooltipContent>
              </Tooltip>
            </div>

            {/* Primary Nav */}
            <nav aria-label="Navegación principal" className="flex-1 space-y-0.5 overflow-y-auto overflow-x-hidden py-4">
              {primaryNav.slice(0, 1).map((item) => (
                <SidebarNavItem key={item.href} item={item} pathname={pathname} collapsed={collapsed} />
              ))}

              {renderTeacherSubjectsBlock(collapsed)}

              {primaryNav.slice(1).map((item) => (
                <SidebarNavItem key={item.href} item={item} pathname={pathname} collapsed={collapsed} />
              ))}
            </nav>

            {/* Bottom Profile + Logout pinned at sidebar footer */}
            <div className="shrink-0 space-y-0.5 border-t border-sidebar-border pb-4 pt-3">
              <SidebarNavItem item={profileNavItem} pathname={pathname} collapsed={collapsed} />
              <div className="px-2">{renderLogoutButton(collapsed)}</div>
            </div>
          </aside>
        ) : (
          <aside
            aria-label="Navegación principal"
            className="sticky top-0 z-20 hidden h-screen w-[88px] shrink-0 flex-col items-center justify-between border-r border-sidebar-border bg-sidebar py-3 text-sidebar-foreground lg:flex"
          >
            <div className="flex min-h-0 w-full flex-1 flex-col items-center gap-2.5 overflow-y-auto overflow-x-hidden px-1.5">
              {/* Institutional Emblem */}
              <Link
                href={dashboardLink}
                aria-label="Inicio SGA IESNH"
                className="relative flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-card p-1 shadow-2xs ring-1 ring-border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                <Image src="/IsnhLogo.png" width={36} height={36} alt="IESNH" className="object-contain" priority />
              </Link>

              <nav aria-label="Secciones del portal" className="flex w-full flex-col items-center gap-0.5">
                {primaryNav.map((item) => {
                  const Icon = item.icon;
                  const active = isRouteActive(pathname, item.href);
                  return (
                    <Link
                      key={item.href}
                      href={item.href}
                      aria-current={active ? 'page' : undefined}
                      className={cn(
                        'group flex w-full flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-center transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        active ? 'text-secondary' : 'text-muted-foreground hover:text-primary',
                      )}
                    >
                      <span
                        className={cn(
                          'flex size-8 items-center justify-center rounded-full transition-colors motion-reduce:transition-none',
                          active
                            ? 'bg-secondary-container/25 text-secondary dark:bg-primary-container dark:text-on-primary-container'
                            : 'group-hover:bg-muted',
                        )}
                      >
                        <Icon aria-hidden="true" className="size-[18px] stroke-[1.8]" />
                      </span>
                      <span
                        className={cn(
                          'line-clamp-2 w-full text-[10.5px] leading-[1.15]',
                          active ? 'font-semibold text-secondary' : 'font-medium',
                        )}
                      >
                        {item.label}
                      </span>
                    </Link>
                  );
                })}
              </nav>
            </div>

            {/* Pinned Bottom Más opciones menu */}
            <div className="w-full shrink-0 border-t border-sidebar-border px-1.5 pt-2">
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <button
                    type="button"
                    aria-label="Más opciones"
                    className="flex w-full flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-muted-foreground transition-colors motion-reduce:transition-none hover:bg-muted hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                  >
                    <MoreVertical aria-hidden="true" className="size-[19px]" />
                    <span className="text-[10.5px] font-medium leading-[1.15]">Más opciones</span>
                  </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent side="right" align="end" sideOffset={10} className="w-60 rounded-[16px] p-1.5">
                  <DropdownMenuLabel className="px-2.5 py-1.5 text-xs text-muted-foreground">
                    Mi cuenta · DNI {dni || userName}
                  </DropdownMenuLabel>
                  <DropdownMenuSeparator />
                  <DropdownMenuGroup>
                    <DropdownMenuItem asChild className="rounded-lg">
                      <Link href={profileLink}>
                        <UserRound aria-hidden="true" />
                        Mi perfil y datos personales
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild className="rounded-lg">
                      <Link href="/sga/dashboard#legajo">
                        <FolderOpen aria-hidden="true" />
                        Legajo digital
                      </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem
                      onSelect={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                      className="rounded-lg"
                    >
                      {mounted && theme === 'dark' ? <Sun aria-hidden="true" /> : <Moon aria-hidden="true" />}
                      {mounted && theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'}
                    </DropdownMenuItem>
                  </DropdownMenuGroup>
                  <DropdownMenuSeparator />
                  <DropdownMenuItem
                    onSelect={() => void logoutAction()}
                    className="rounded-lg text-destructive focus:text-destructive"
                  >
                    <LogOut aria-hidden="true" />
                    Cerrar sesión
                  </DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            </div>
          </aside>
        )}

        {/* Main Column */}
        <div className="flex min-w-0 flex-1 flex-col bg-background">
          {/* Topbar: Deep Institutional Navy Band (108px lg) for Students / Neutral Sticky Header for Teachers */}
          <header
            className={cn(
              'px-4 md:px-8',
              isTeacher
                ? 'sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-border/60 bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/85'
                : 'relative z-10 bg-gradient-to-r from-primary to-primary-container py-2 text-on-primary-container lg:h-[108px] lg:pb-0 lg:pt-2.5',
            )}
          >
            <div className={cn('flex w-full items-center justify-between gap-3', !isTeacher && 'mx-auto h-12 max-w-[1160px]')}>
              <div className="flex min-w-0 items-center gap-2.5">
                {/* Mobile Sheet Drawer */}
                <Sheet open={mobileMenuOpen} onOpenChange={setMobileMenuOpen}>
                  <SheetTrigger asChild>
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon-sm"
                      className={cn(
                        'lg:hidden',
                        !isTeacher && 'text-on-primary-container hover:bg-primary/40 hover:text-on-primary-container',
                      )}
                      aria-label="Abrir navegación"
                    >
                      <Menu aria-hidden="true" className="size-5" />
                    </Button>
                  </SheetTrigger>
                  <SheetContent side="left" showCloseButton={false} className="w-[min(19rem,88vw)] gap-0 bg-sidebar p-0 text-sidebar-foreground">
                    <SheetHeader className="flex-row items-center justify-between border-b border-sidebar-border px-4 py-3.5 text-left">
                      <div className="flex items-center gap-2.5">
                        <span className="flex size-9 items-center justify-center overflow-hidden rounded-full bg-card p-0.5 ring-1 ring-border">
                          <Image src="/IsnhLogo.png" width={36} height={36} alt="Emblema institucional IESNH" className="object-contain" />
                        </span>
                        <div>
                          <SheetTitle className="font-display text-base font-normal text-primary">IESNH</SheetTitle>
                          <SheetDescription className="text-xs">Ciclo lectivo {academicYear}</SheetDescription>
                        </div>
                      </div>
                      <SheetClose asChild>
                        <Button type="button" variant="ghost" size="icon-sm" aria-label="Cerrar navegación">
                          <X aria-hidden="true" className="size-4" />
                        </Button>
                      </SheetClose>
                    </SheetHeader>

                    <div className="flex-1 space-y-0.5 overflow-y-auto overscroll-contain py-4">
                      {primaryNav.slice(0, 1).map((item) => (
                        <SidebarNavItem
                          key={item.href}
                          item={item}
                          pathname={pathname}
                          collapsed={false}
                          onNavigate={() => setMobileMenuOpen(false)}
                        />
                      ))}

                      {isTeacher && renderTeacherSubjectsBlock(false, () => setMobileMenuOpen(false))}

                      {primaryNav.slice(1).map((item) => (
                        <SidebarNavItem
                          key={item.href}
                          item={item}
                          pathname={pathname}
                          collapsed={false}
                          onNavigate={() => setMobileMenuOpen(false)}
                        />
                      ))}
                    </div>

                    <div className="shrink-0 space-y-0.5 border-t border-sidebar-border pb-4 pt-3">
                      <SidebarNavItem
                        item={profileNavItem}
                        pathname={pathname}
                        collapsed={false}
                        onNavigate={() => setMobileMenuOpen(false)}
                      />
                      <div className="px-2">{renderLogoutButton(false)}</div>
                    </div>
                  </SheetContent>
                </Sheet>

                {/* Mobile emblem */}
                <Link href={dashboardLink} className="flex shrink-0 items-center gap-2 lg:hidden">
                  <span className="flex size-8 items-center justify-center overflow-hidden rounded-full bg-card p-0.5 ring-1 ring-border">
                    <Image src="/IsnhLogo.png" width={32} height={32} alt="IESNH" className="object-contain" />
                  </span>
                </Link>

                {isTeacher ? (
                  <div className="flex min-w-0 items-center gap-2.5">
                    <span className="truncate text-sm font-semibold text-foreground lg:hidden">
                      {sectionLabel}
                    </span>
                    <span className="hidden truncate font-mono text-xs tabular-nums text-muted-foreground lg:inline-block">
                      {dni
                        ? `Ciclo Lectivo ${academicYear} · DNI ${dni}`
                        : `Ciclo Lectivo ${academicYear}`}
                    </span>
                  </div>
                ) : isStudentHome ? (
                  <p className="truncate text-sm font-medium capitalize text-on-primary-container">
                    {todayFormatted}
                  </p>
                ) : (
                  <Link
                    href={dashboardLink}
                    className="inline-flex min-w-0 items-center gap-1.5 rounded-full py-1 pr-2 text-sm font-semibold text-on-primary-container transition-opacity motion-reduce:transition-none hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-container"
                  >
                    <ChevronLeft aria-hidden="true" className="size-4 shrink-0" />
                    <span className="truncate">{sectionLabel}</span>
                  </Link>
                )}
              </div>

              {/* Topbar Right Utilities */}
              <div className="flex items-center gap-2">
                {!isTeacher && (
                  <div className="mr-2 hidden items-center gap-4 text-xs font-medium text-on-primary-container/85 md:flex">
                    <Link
                      href="/sga/dashboard#legajo"
                      className="transition-colors motion-reduce:transition-none hover:text-on-primary-container"
                    >
                      Legajo
                    </Link>
                    <Link
                      href="/sga/comprobantes"
                      className="transition-colors motion-reduce:transition-none hover:text-on-primary-container"
                    >
                      Comprobantes
                    </Link>
                  </div>
                )}

                <Button
                  type="button"
                  variant="ghost"
                  size="icon-sm"
                  onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                  aria-label={mounted && theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'}
                  className={cn(
                    'hidden size-9 rounded-full transition-colors motion-reduce:transition-none sm:inline-flex',
                    isTeacher
                      ? 'border border-border bg-card text-foreground hover:bg-muted'
                      : 'text-on-primary-container/90 hover:bg-primary/40 hover:text-on-primary-container',
                  )}
                >
                  {mounted && theme === 'dark' ? (
                    <Sun aria-hidden="true" className="size-4" />
                  ) : (
                    <Moon aria-hidden="true" className="size-4" />
                  )}
                </Button>

                <DropdownMenu onOpenChange={handleNotificationsOpen}>
                  <DropdownMenuTrigger asChild>
                    <button
                      type="button"
                      aria-label={unreadCount > 0 ? `Notificaciones, ${unreadCount} sin leer` : 'Notificaciones académicas'}
                      className={cn(
                        'relative inline-flex size-9 items-center justify-center rounded-full transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        isTeacher
                          ? 'bg-secondary-container/25 text-primary hover:bg-secondary-container/40'
                          : 'text-on-primary-container hover:bg-primary/40',
                      )}
                    >
                      <Bell aria-hidden="true" className="size-[18px]" />
                      {unreadCount > 0 ? (
                        <span
                          className={cn(
                            'absolute right-1.5 top-1.5 size-2 rounded-full',
                            isTeacher ? 'bg-secondary ring-2 ring-background' : 'bg-secondary-container',
                          )}
                        />
                      ) : null}
                    </button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end" sideOffset={8} className="max-h-[min(32rem,80vh)] w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-[16px] p-0">
                    <div className="flex items-center gap-2 border-b border-border px-4 py-3">
                      <BellRing aria-hidden="true" className="size-4 text-secondary" />
                      <p className="text-sm font-semibold">Notificaciones</p>
                    </div>
                    <div className="max-h-[26rem] overflow-y-auto overscroll-contain">
                      {notifications.length === 0 ? (
                        <div className="px-5 py-10 text-center">
                          <Bell aria-hidden="true" className="mx-auto size-7 text-muted-foreground/40" />
                          <p className="mt-3 text-sm font-medium">No hay novedades</p>
                          <p className="mt-1 text-xs text-muted-foreground">
                            Las novedades académicas aparecerán aquí.
                          </p>
                        </div>
                      ) : (
                        notifications.map((notification) => (
                          <div
                            key={notification.id}
                            className="group relative flex gap-3 border-b border-border px-4 py-3 last:border-b-0 hover:bg-muted/50"
                          >
                            <NotificationIcon type={notification.data.tipo} />
                            <div className="min-w-0 flex-1 pr-6">
                              <p className="break-words text-sm font-semibold">{notification.data.titulo}</p>
                              <p className="mt-1 break-words text-xs leading-5 text-muted-foreground">
                                {notification.data.mensaje}
                              </p>
                              <time className="mt-2 block font-mono text-[11px] text-muted-foreground" dateTime={notification.created_at}>
                                {notificationDateFormatter.format(new Date(notification.created_at))}
                              </time>
                            </div>
                            <button
                              type="button"
                              onClick={(event) => deleteNotification(notification.id, event)}
                              className="absolute right-1.5 top-1.5 inline-flex size-9 items-center justify-center rounded-full text-muted-foreground opacity-100 transition-colors hover:bg-error-container hover:text-on-error-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100"
                              aria-label="Eliminar notificación"
                            >
                              <X aria-hidden="true" className="size-4" />
                            </button>
                          </div>
                        ))
                      )}
                    </div>
                  </DropdownMenuContent>
                </DropdownMenu>

                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <button
                      type="button"
                      aria-label="Abrir menú de cuenta"
                      className={cn(
                        'inline-flex h-9 items-center gap-2 rounded-full pl-1.5 pr-2.5 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        isTeacher
                          ? 'border border-border bg-card text-foreground hover:bg-muted'
                          : 'border border-on-primary-container/25 bg-primary/45 text-on-primary-container hover:bg-primary/70',
                      )}
                    >
                      <Avatar className="size-7 shrink-0 rounded-full">
                        <AvatarFallback
                          className={cn(
                            'rounded-full text-[11px] font-semibold',
                            isTeacher
                              ? 'bg-primary text-primary-foreground'
                              : 'bg-secondary text-secondary-foreground',
                          )}
                        >
                          {initials}
                        </AvatarFallback>
                      </Avatar>
                      <span className="hidden max-w-[120px] truncate sm:inline">{firstName}</span>
                      <ChevronDown aria-hidden="true" className="size-3.5 opacity-80" />
                    </button>
                  </DropdownMenuTrigger>
                  <DropdownMenuContent align="end" sideOffset={8} className="w-64 rounded-[16px] p-1.5">
                    <DropdownMenuLabel className="flex items-center gap-2.5 p-2">
                      <Avatar className="size-9 shrink-0 rounded-full">
                        <AvatarFallback className="rounded-full bg-primary text-xs font-semibold text-primary-foreground">
                          {initials}
                        </AvatarFallback>
                      </Avatar>
                      <div className="min-w-0">
                        <span className="block truncate text-sm font-semibold text-foreground">{displayName}</span>
                        <span className="block truncate text-xs font-normal text-muted-foreground">
                          {email || (dni ? `DNI ${dni} · Ciclo ${academicYear}` : isTeacher ? `Docente · Ciclo ${academicYear}` : `Alumno · Ciclo ${academicYear}`)}
                        </span>
                      </div>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuGroup>
                      <DropdownMenuItem asChild className="rounded-lg">
                        <Link href={profileLink}>
                          <Settings aria-hidden="true" />
                          Mi perfil y configuración
                        </Link>
                      </DropdownMenuItem>
                      <DropdownMenuItem
                        onSelect={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                        className="rounded-lg"
                      >
                        {mounted && theme === 'dark' ? <Sun aria-hidden="true" /> : <Moon aria-hidden="true" />}
                        {mounted && theme === 'dark' ? 'Usar tema claro' : 'Usar tema oscuro'}
                      </DropdownMenuItem>
                    </DropdownMenuGroup>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                      onSelect={() => void logoutAction()}
                      className="rounded-lg text-destructive focus:text-destructive"
                    >
                      <LogOut aria-hidden="true" />
                      Cerrar sesión
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </div>
            </div>
          </header>

          {/* Page Content */}
          <main
            id="contenido-principal"
            tabIndex={-1}
            className={cn(
              'relative z-20 flex-1 px-4 focus:outline-none md:px-8',
              isTeacher ? 'pb-10 pt-3' : 'pb-24 pt-4 lg:pb-10 lg:pt-0',
            )}
          >
            <div className="mx-auto w-full max-w-[1160px]">{children}</div>
          </main>
        </div>

        {/* Fixed Mobile Bottom Navigation (students only, matching Stitch mobile spec) */}
        {!isTeacher && (
          <nav
            aria-label="Navegación inferior"
            className={cn(
              'fixed inset-x-0 bottom-0 z-30 grid items-center border-t border-border bg-card/95 px-1 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 backdrop-blur lg:hidden',
              mobileBottomItems.length === 5 ? 'grid-cols-5' : 'grid-cols-3',
            )}
          >
            {mobileBottomItems.map((item) => {
              const Icon = item.icon;
              const active = isRouteActive(pathname, item.href);
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  aria-current={active ? 'page' : undefined}
                  className={cn(
                    'flex min-w-0 flex-col items-center gap-0.5 rounded-xl py-1 text-[11px] font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    active ? 'text-primary' : 'text-muted-foreground',
                  )}
                >
                  <span
                    className={cn(
                      'flex h-7 w-11 items-center justify-center rounded-full transition-colors motion-reduce:transition-none',
                      active && 'bg-secondary-container/25 text-primary',
                    )}
                  >
                    <Icon aria-hidden="true" className="size-[19px]" />
                  </span>
                  <span className="max-w-full truncate px-0.5">{item.shortLabel || item.label}</span>
                </Link>
              );
            })}
          </nav>
        )}
      </div>
    </TooltipProvider>
  );
}
