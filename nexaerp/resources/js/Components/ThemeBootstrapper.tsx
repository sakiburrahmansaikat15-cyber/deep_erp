import { PropsWithChildren, useEffect } from 'react';
import { useThemeStore } from '@/stores/theme';

export default function ThemeBootstrapper({ children }: PropsWithChildren) {
    const mode = useThemeStore((s) => s.mode);
    const applyToDom = useThemeStore((s) => s.applyToDom);

    useEffect(() => {
        applyToDom();
    }, [mode, applyToDom]);

    useEffect(() => {
        if (mode !== 'system') return;
        if (!window.matchMedia) return;

        const mql = window.matchMedia('(prefers-color-scheme: dark)');
        const listener = () => applyToDom();

        mql.addEventListener('change', listener);
        return () => mql.removeEventListener('change', listener);
    }, [mode, applyToDom]);

    return <>{children}</>;
}

