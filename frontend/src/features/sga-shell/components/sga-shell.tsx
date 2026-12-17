'use client';

import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import type { MouseEvent as ReactMouseEvent, ReactNode } from 'react';
import Image from 'next/image';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useTheme } from 'next-themes';
import {
  Archive,
  Bell,
  BellRing,
  BookOpen,
  CalendarDays,
  ChartNoAxesColumnIncreasing,
  CheckCircle,
  ChevronDown,
  ChevronRight,
  ClipboardList,
  FileText,
  GraduationCap,
  Home,
  Info,
  LogOut,
  Menu,
  Moon,
  PanelLeft,
  Settings,
  Sun,
  X,
  AlertTriangle,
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
  role: string;
  academicYear: number;
  studentStatus?: string;
  children?: ReactNode;
}

interface NavigationItem {
  label: string;
  href: string;
  icon: LucideIcon;
}

interface TeacherSubject {
  id: string | number;
  nombre: string;
  cerrada?: boolean;
  ciclo_lectivo?: string | number | null;
}

const SIDEBAR_STORAGE_KEY = 'sga-sidebar-collapsed';

const studentNavigation: NavigationItem[] = [
  { label: 'Mi panel', href: '/sga/dashboard', icon: Home },
  { label: 'Inscripción', href: '/sga/materias', icon: BookOpen },
  { label: 'Mis cursos', href: '/sga/cursos', icon: CalendarDays },
  { label: 'Mesas', href: '/sga/mesas', icon: FileText },
  { label: 'Trayectoria', href: '/sga/situacion-academica', icon: ChartNoAxesColumnIncreasing },
  { label: 'Trámites', href: '/sga/tramites', icon: GraduationCap },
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
  return pathname === href || pathname.startsWith(`${href}/`);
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
  if (pathname.startsWith('/sga/docente/perfil') || pathname.startsWith('/sga/perfil')) return 'Configuración';

  const items = isTeacher ? teacherNavigation : studentNavigation;
  const match = items.find((item) => isRouteActive(pathname, item.href));
  if (match) return match.label;
  return isTeacher ? 'Portal docente' : 'Portal del alumno';
}

function NotificationIcon({ type }: { type?: string }) {
  if (type === 'success') return <CheckCircle aria-hidden="true" className="size-5 shrink-0 text-emerald-500" />;
  if (type === 'warning') return <AlertTriangle aria-hidden="true" className="size-5 shrink-0 text-amber-500" />;
  return <Info aria-hidden="true" className="size-5 shrink-0 text-primary" />;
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
  const active = isRouteActive(pathname, item.href);
  const Icon = item.icon;

  const linkNode = (
    <Link
      href={item.href}
      onClick={onNavigate}
      aria-current={active ? 'page' : undefined}
      className={cn(
        'flex h-[42px] items-center gap-3.5 rounded-2xl px-3.5 text-[15px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
        collapsed && 'justify-center px-0',
        active
          ? 'bg-sidebar-active text-sidebar-active-foreground font-semibold'
          : 'font-normal text-sidebar-foreground hover:bg-foreground/[0.045]',
      )}
    >
      <Icon
        aria-hidden="true"
        className={cn('size-[19px] shrink-0 stroke-[1.75]', active && 'text-sidebar-active-foreground')}
      />
      {!collapsed && <span className="min-w-0 flex-1 truncate">{item.label}</span>}
    </Link>
  );

  return (
    <div className="relative px-2.5">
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
      {active && (
        <span
          aria-hidden="true"
          className="absolute right-0 top-1.5 bottom-1.5 w-[3.5px] rounded-l-full bg-primary"
        />
      )}
    </div>
  );
}

export function SgaShell({
  userName,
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
  const displayName = userName || (isTeacher ? 'Docente' : 'Alumno');
  const nameParts = displayName.trim().split(/\s+/).filter(Boolean);
  const initials =
    nameParts.length >= 2
      ? `${nameParts[0][0]}${nameParts[nameParts.length - 1][0]}`.toUpperCase()
      : displayName.trim().slice(0, 2).toUpperCase() || (isTeacher ? 'DO' : 'AL');
  const navigation = isTeacher
    ? teacherNavigation
    : studentNavigation.filter(
        (item) => !isGraduate || ['/sga/dashboard', '/sga/situacion-academica', '/sga/tramites'].includes(item.href),
      );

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

  const renderTeacherSubjectsBlock = (isCompact: boolean, onNavigate?: () => void) => {
    if (!isTeacher) return null;

    if (isCompact) {
      return (
        <div className="relative px-2.5">
          <DropdownMenu>
            <Tooltip>
              <TooltipTrigger asChild>
                <DropdownMenuTrigger asChild>
                  <button
                    type="button"
                    aria-label="Materias"
                    className={cn(
                      'flex h-[42px] w-full items-center justify-center rounded-2xl px-0 text-[15px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                      isSubjectsRoute
                        ? 'bg-sidebar-active text-sidebar-active-foreground font-semibold'
                        : 'font-normal text-sidebar-foreground hover:bg-foreground/[0.045]',
                    )}
                  >
                    <BookOpen
                      aria-hidden="true"
                      className={cn('size-[19px] stroke-[1.75]', isSubjectsRoute && 'text-sidebar-active-foreground')}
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
                      <span className="text-xs tabular-nums text-muted-foreground">
                        {subject.ciclo_lectivo || ''}
                      </span>
                    </Link>
                  </DropdownMenuItem>
                ))}
              </>
            ) : null}
          </DropdownMenuContent>
        </DropdownMenu>
        {isSubjectsRoute && (
          <span
            aria-hidden="true"
            className="absolute right-0 top-1.5 bottom-1.5 w-[3.5px] rounded-l-full bg-primary"
          />
        )}
      </div>
      );
    }

    return (
      <div className="space-y-0.5">
        <div className="relative px-2.5">
          <button
            type="button"
            onClick={() => setSubjectsExpandedOverride(!(subjectsExpandedOverride ?? isSubjectsRoute))}
            aria-expanded={subjectsExpanded}
            className={cn(
              'flex h-[42px] w-full items-center gap-3.5 rounded-2xl px-3.5 text-left text-[15px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              isSubjectsRoute
                ? 'bg-sidebar-active text-sidebar-active-foreground font-semibold'
                : 'font-normal text-sidebar-foreground hover:bg-foreground/[0.045]',
            )}
          >
            <BookOpen
              aria-hidden="true"
              className={cn('size-[19px] shrink-0 stroke-[1.75]', isSubjectsRoute && 'text-sidebar-active-foreground')}
            />
            <span className="min-w-0 flex-1 truncate">Materias</span>
            {subjectsExpanded ? (
              <ChevronDown aria-hidden="true" className="size-4 shrink-0 opacity-65" />
            ) : (
              <ChevronRight aria-hidden="true" className="size-4 shrink-0 opacity-65" />
            )}
          </button>
          {isSubjectsRoute && (
            <span
              aria-hidden="true"
              className="absolute right-0 top-1.5 bottom-1.5 w-[3.5px] rounded-l-full bg-primary"
            />
          )}
        </div>

        {subjectsExpanded && (
          <div className="space-y-0.5 px-2.5">
            {loadingSubjects ? (
              <p className="px-3.5 py-2 text-xs text-muted-foreground">Cargando materias…</p>
            ) : activeSubjects.length === 0 ? (
              <p className="px-3.5 py-2 text-xs text-muted-foreground">Sin materias activas</p>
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
                        'flex h-10 w-full items-center justify-between gap-2 rounded-2xl pl-10 pr-3 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        subjectActive
                          ? 'bg-primary/10 text-primary font-semibold'
                          : 'text-sidebar-foreground/85 hover:bg-foreground/[0.045] hover:text-sidebar-foreground',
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
                                'flex h-9 items-center gap-2.5 rounded-2xl pl-10 pr-3 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                active
                                  ? 'bg-sidebar-active/80 text-sidebar-active-foreground font-semibold'
                                  : 'text-muted-foreground hover:bg-foreground/[0.045] hover:text-sidebar-foreground',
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
                  className="flex h-9 w-full items-center justify-between gap-2 rounded-2xl pl-10 pr-3 text-left text-sm font-medium text-muted-foreground transition-colors hover:bg-foreground/[0.045] hover:text-sidebar-foreground"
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
                            'flex h-9 items-center justify-between gap-2 rounded-2xl pl-10 pr-3 text-sm transition-colors',
                            isRouteActive(pathname, href)
                              ? 'bg-sidebar-active/80 text-sidebar-active-foreground font-semibold'
                              : 'text-muted-foreground hover:bg-foreground/[0.045] hover:text-sidebar-foreground',
                          )}
                          title={subject.nombre}
                        >
                          <span className="min-w-0 flex-1 truncate">{subject.nombre}</span>
                          {subject.ciclo_lectivo ? (
                            <span className="text-xs tabular-nums opacity-70">{subject.ciclo_lectivo}</span>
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

  const renderAccountMenu = (isCompact: boolean) => (
    <div className="px-2.5">
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <button
            type="button"
            aria-label="Abrir menú de cuenta"
            className={cn(
              'flex h-[42px] w-full items-center gap-3.5 rounded-2xl px-3.5 text-left text-[15px] font-normal text-sidebar-foreground transition-colors hover:bg-foreground/[0.045] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
              isCompact && 'justify-center px-0',
            )}
          >
            <Avatar className="size-7 shrink-0 rounded-full">
              <AvatarFallback className="rounded-full bg-primary text-[11px] font-bold tracking-tight text-primary-foreground">
                {initials}
              </AvatarFallback>
            </Avatar>
            {!isCompact && <span className="min-w-0 flex-1 truncate">{displayName}</span>}
          </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent side={isCompact ? 'right' : 'top'} align="start" sideOffset={8} className="w-60">
          <DropdownMenuLabel>
            <span className="block truncate text-sm">{displayName}</span>
            <span className="mt-0.5 block text-xs font-normal text-muted-foreground">
              {isTeacher ? 'Docente' : 'Alumno'} · Ciclo {academicYear}
            </span>
          </DropdownMenuLabel>
          <DropdownMenuSeparator />
          <DropdownMenuGroup>
            <DropdownMenuItem asChild>
              <Link href={profileLink}>
                <Settings aria-hidden="true" />
                Configuración
              </Link>
            </DropdownMenuItem>
            <DropdownMenuItem onSelect={() => setTheme(theme === 'dark' ? 'light' : 'dark')}>
              {mounted && theme === 'dark' ? <Sun aria-hidden="true" /> : <Moon aria-hidden="true" />}
              {mounted && theme === 'dark' ? 'Usar tema claro' : 'Usar tema oscuro'}
            </DropdownMenuItem>
          </DropdownMenuGroup>
          <DropdownMenuSeparator />
          <DropdownMenuItem
            onSelect={() => void logoutAction()}
            className="text-destructive focus:text-destructive"
          >
            <LogOut aria-hidden="true" />
            Cerrar sesión
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  );

  return (
    <TooltipProvider>
      <div className="flex min-h-screen bg-background">
        {/* Desktop Sidebar */}
        <aside
          aria-label="Navegación lateral"
          className={cn(
            'sticky top-0 hidden h-screen shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground rounded-br-2xl transition-[width] duration-200 lg:flex',
            collapsed ? 'w-[72px]' : 'w-[232px]',
          )}
        >
          {/* Brand + Collapse */}
          <div
            className={cn(
              'flex h-14 shrink-0 items-center gap-2 px-4',
              collapsed ? 'justify-center' : 'justify-between',
            )}
          >
            {!collapsed && (
              <Link
                href={dashboardLink}
                className="flex min-w-0 items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                translate="no"
              >
                <span className="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-white">
                  <Image src="/IsnhLogo.png" width={32} height={32} alt="Logo del IES Nuevo Horizonte" priority />
                </span>
                <span className="min-w-0 leading-tight">
                  <span className="block text-base font-bold tracking-tight text-primary">SGA</span>
                  <span className="block truncate text-xs text-muted-foreground">IES Nuevo Horizonte</span>
                </span>
              </Link>
            )}

            <Tooltip>
              <TooltipTrigger asChild>
                <Button
                  type="button"
                  variant="ghost"
                  size="icon-sm"
                  onClick={toggleCollapsed}
                  aria-label={collapsed ? 'Expandir menú' : 'Minimizar menú'}
                  className="text-sidebar-foreground hover:bg-foreground/[0.05] hover:text-sidebar-foreground"
                >
                  <PanelLeft aria-hidden="true" className="size-[18px] stroke-[1.75]" />
                </Button>
              </TooltipTrigger>
              <TooltipContent side="right" sideOffset={8}>
                {collapsed ? 'Expandir menú' : 'Minimizar menú'}
              </TooltipContent>
            </Tooltip>
          </div>

          {/* Primary Nav */}
          <nav aria-label="Navegación principal" className="flex-1 space-y-0.5 overflow-y-auto overflow-x-hidden py-2">
            {navigation.slice(0, 1).map((item) => (
              <SidebarNavItem key={item.href} item={item} pathname={pathname} collapsed={collapsed} />
            ))}

            {isTeacher && renderTeacherSubjectsBlock(collapsed)}

            {navigation.slice(1).map((item) => (
              <SidebarNavItem key={item.href} item={item} pathname={pathname} collapsed={collapsed} />
            ))}
          </nav>

          {/* Fixed Footer */}
          <div className="shrink-0 space-y-0.5 border-t border-sidebar-border py-2.5">
            <SidebarNavItem
              item={{ label: 'Configuración', href: profileLink, icon: Settings }}
              pathname={pathname}
              collapsed={collapsed}
            />
            {renderAccountMenu(collapsed)}
          </div>
        </aside>

        {/* Main Column */}
        <div className="flex min-w-0 flex-1 flex-col bg-background">
          {/* Minimal Topbar */}
          <header className="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 bg-background/95 px-4 backdrop-blur supports-[backdrop-filter]:bg-background/85 md:px-8">
            <div className="flex min-w-0 items-center gap-2.5">
              {/* Mobile Sheet Drawer */}
              <Sheet open={mobileMenuOpen} onOpenChange={setMobileMenuOpen}>
                <SheetTrigger asChild>
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    className="lg:hidden"
                    aria-label="Abrir navegación"
                  >
                    <Menu aria-hidden="true" className="size-4" />
                  </Button>
                </SheetTrigger>
                <SheetContent side="left" showCloseButton={false} className="w-[min(19rem,88vw)] gap-0 bg-sidebar p-0 text-sidebar-foreground">
                  <SheetHeader className="flex-row items-center justify-between border-b border-sidebar-border px-4 py-3.5 text-left">
                    <div className="flex items-center gap-2.5">
                      <span className="flex size-8 items-center justify-center overflow-hidden rounded-xl border border-border bg-white">
                        <Image src="/IsnhLogo.png" width={32} height={32} alt="Logo del IES Nuevo Horizonte" />
                      </span>
                      <div>
                        <SheetTitle className="text-sm font-bold text-primary">SGA</SheetTitle>
                        <SheetDescription className="text-xs">Ciclo lectivo {academicYear}</SheetDescription>
                      </div>
                    </div>
                    <SheetClose asChild>
                      <Button type="button" variant="ghost" size="icon-sm" aria-label="Cerrar navegación">
                        <X aria-hidden="true" className="size-4" />
                      </Button>
                    </SheetClose>
                  </SheetHeader>

                  <div className="flex-1 space-y-0.5 overflow-y-auto overscroll-contain py-3">
                    {navigation.slice(0, 1).map((item) => (
                      <SidebarNavItem
                        key={item.href}
                        item={item}
                        pathname={pathname}
                        collapsed={false}
                        onNavigate={() => setMobileMenuOpen(false)}
                      />
                    ))}

                    {isTeacher && renderTeacherSubjectsBlock(false, () => setMobileMenuOpen(false))}

                    {navigation.slice(1).map((item) => (
                      <SidebarNavItem
                        key={item.href}
                        item={item}
                        pathname={pathname}
                        collapsed={false}
                        onNavigate={() => setMobileMenuOpen(false)}
                      />
                    ))}
                  </div>

                  <div className="border-t border-sidebar-border py-3 space-y-0.5">
                    <SidebarNavItem
                      item={{ label: 'Configuración', href: profileLink, icon: Settings }}
                      pathname={pathname}
                      collapsed={false}
                      onNavigate={() => setMobileMenuOpen(false)}
                    />
                    {renderAccountMenu(false)}
                  </div>
                </SheetContent>
              </Sheet>

              <span className="truncate text-sm font-medium text-muted-foreground">{sectionLabel}</span>
            </div>

            {/* Topbar Right Utilities */}
            <div className="flex items-center gap-1.5">
              <span className="hidden h-8 items-center rounded-xl px-2.5 text-sm font-medium text-muted-foreground sm:inline-flex">
                Ciclo <span className="ml-1 tabular-nums text-foreground">{academicYear}</span>
              </span>

              <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                aria-label={mounted && theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'}
                className="text-muted-foreground hover:text-foreground"
              >
                {mounted && theme === 'dark' ? (
                  <Sun aria-hidden="true" className="size-4" />
                ) : (
                  <Moon aria-hidden="true" className="size-4" />
                )}
              </Button>

              <DropdownMenu onOpenChange={handleNotificationsOpen}>
                <DropdownMenuTrigger asChild>
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    className="relative text-muted-foreground hover:text-foreground"
                    aria-label={unreadCount > 0 ? `Notificaciones, ${unreadCount} sin leer` : 'Notificaciones'}
                  >
                    <Bell aria-hidden="true" className="size-4" />
                    {unreadCount > 0 ? (
                      <span className="absolute right-1.5 top-1.5 size-2 rounded-full bg-destructive ring-2 ring-background" />
                    ) : null}
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" sideOffset={8} className="max-h-[min(32rem,80vh)] w-[min(24rem,calc(100vw-2rem))] overflow-hidden p-0">
                  <div className="flex items-center gap-2 border-b border-border px-4 py-3">
                    <BellRing aria-hidden="true" className="size-4 text-primary" />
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
                          className="group relative flex gap-3 border-b border-border px-4 py-3 last:border-b-0 hover:bg-muted/40"
                        >
                          <NotificationIcon type={notification.data.tipo} />
                          <div className="min-w-0 flex-1 pr-6">
                            <p className="break-words text-sm font-semibold">{notification.data.titulo}</p>
                            <p className="mt-1 break-words text-xs leading-5 text-muted-foreground">
                              {notification.data.mensaje}
                            </p>
                            <time className="mt-2 block text-xs text-muted-foreground" dateTime={notification.created_at}>
                              {notificationDateFormatter.format(new Date(notification.created_at))}
                            </time>
                          </div>
                          <button
                            type="button"
                            onClick={(event) => deleteNotification(notification.id, event)}
                            className="absolute right-2 top-2 rounded-lg p-1.5 text-muted-foreground opacity-100 transition-colors hover:bg-destructive/10 hover:text-destructive focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100"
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
            </div>
          </header>

          {/* Page Content */}
          <main id="contenido-principal" className="flex-1 px-4 pb-10 pt-2 md:px-8">
            <div className="mx-auto w-full max-w-[1440px]">{children}</div>
          </main>
        </div>
      </div>
    </TooltipProvider>
  );
}
