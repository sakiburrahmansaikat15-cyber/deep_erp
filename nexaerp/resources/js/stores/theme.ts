import { create } from 'zustand';
import { persist } from 'zustand/middleware';

export type ThemeMode = 'light' | 'dark' | 'system';

type ThemeState = {
    mode: ThemeMode;
    setMode: (mode: ThemeMode) => void;
    toggle: () => void;
    applyToDom: () => void;
};

function resolveMode(mode: ThemeMode): Exclude<ThemeMode, 'system'> {
    if (mode !== 'system') return mode;
    if (typeof window === 'undefined') return 'light';
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

export const useThemeStore = create<ThemeState>()(
    persist(
        (set, get) => ({
            mode: 'system',
            setMode: (mode) => set({ mode }),
            toggle: () => {
                const current = resolveMode(get().mode);
                set({ mode: current === 'dark' ? 'light' : 'dark' });
            },
            applyToDom: () => {
                if (typeof document === 'undefined') return;
                const resolved = resolveMode(get().mode);
                document.documentElement.classList.toggle('dark', resolved === 'dark');
            },
        }),
        {
            name: 'nexaerp.theme',
            partialize: (state) => ({ mode: state.mode }),
        },
    ),
);

