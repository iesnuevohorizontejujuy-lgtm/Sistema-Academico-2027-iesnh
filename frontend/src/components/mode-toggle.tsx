'use client';

import { Moon, Sun } from 'lucide-react';
import { useTheme } from 'next-themes';
import { Switch } from '@/components/ui/switch';
import { useMounted } from '@/hooks/use-mounted';

export function ModeToggle() {
    const { theme, setTheme } = useTheme();
    const mounted = useMounted();

    if (!mounted) return <div className="h-9 w-[108px]" />;

    const isDark = theme === 'dark';

    return (
        <div className="flex items-center gap-1 p-0.5">
            <button
                type="button"
                onClick={() => setTheme('light')}
                aria-label="Activar modo claro"
                className="inline-flex size-9 items-center justify-center rounded-full transition-colors duration-150 hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transition-none"
            >
                <Sun
                    className={`size-[18px] transition-[color,transform,opacity] duration-150 motion-reduce:transition-none ${
                        !isDark
                            ? 'scale-105 text-warning'
                            : 'scale-90 text-muted-foreground opacity-60 hover:opacity-100'
                    }`}
                />
            </button>

            <Switch
                checked={isDark}
                onCheckedChange={(checked) => setTheme(checked ? 'dark' : 'light')}
                aria-label="Cambiar tema"
                className="m-0 data-[state=checked]:bg-primary data-[state=unchecked]:bg-muted-foreground/30"
            />

            <button
                type="button"
                onClick={() => setTheme('dark')}
                aria-label="Activar modo oscuro"
                className="inline-flex size-9 items-center justify-center rounded-full transition-colors duration-150 hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transition-none"
            >
                <Moon
                    className={`size-[18px] transition-[color,transform,opacity] duration-150 motion-reduce:transition-none ${
                        isDark
                            ? 'scale-105 text-secondary'
                            : 'scale-90 text-muted-foreground opacity-60 hover:opacity-100'
                    }`}
                />
            </button>
        </div>
    );
}
