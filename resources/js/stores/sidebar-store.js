import { create } from 'zustand'
import { persist } from 'zustand/middleware'

export const useSidebarStore = create(
    persist(
        (set) => ({
            collapsed: false,
            openMenus: [],
            toggleCollapsed: () => set((s) => ({ collapsed: !s.collapsed })),
            toggleMenu: (label) =>
                set((s) => ({
                    openMenus: s.openMenus.includes(label)
                        ? s.openMenus.filter((l) => l !== label)
                        : [...s.openMenus, label],
                })),
        }),
        {
            name: 'sidebar',
            // Only persist collapsed state — openMenus resets on page load so sidebar
            // starts clean (all sections collapsed) on every visit
            partialize: (state) => ({ collapsed: state.collapsed }),
        },
    ),
)
