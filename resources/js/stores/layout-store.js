import { create } from 'zustand'
import { persist } from 'zustand/middleware'

// Default values
const DEFAULT_VARIANT = 'inset'
const DEFAULT_COLLAPSIBLE = 'icon'

export const useLayoutStore = create(
    persist(
        (set) => ({
            collapsible: DEFAULT_COLLAPSIBLE,
            variant: DEFAULT_VARIANT,
            setCollapsible: (newCollapsible) => set({ collapsible: newCollapsible }),
            setVariant: (newVariant) => set({ variant: newVariant }),
            resetLayout: () => set({
                collapsible: DEFAULT_COLLAPSIBLE,
                variant: DEFAULT_VARIANT
            }),
        }),
        {
            name: 'layout',
        }
    )
)
