import { create } from 'zustand'
import { persist } from 'zustand/middleware'

function applyTheme(theme) {
    document.documentElement.classList.toggle('dark', theme === 'dark')
}

export const useThemeStore = create(
    persist(
        (set) => ({
            theme: 'light',
            toggleTheme: () =>
                set((state) => {
                    const next = state.theme === 'light' ? 'dark' : 'light'
                    applyTheme(next)
                    return { theme: next }
                }),
        }),
        {
            name: 'theme',
            onRehydrateStorage: () => (state) => {
                if (state) applyTheme(state.theme)
            },
        },
    ),
)
