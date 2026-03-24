import { create } from 'zustand'

export const useTunnelStore = create((set) => ({
    /** @type {Record<number, { status: string, pid: number|null }>} */
    sessions: {},

    setStatus: (projectId, status, pid = null) =>
        set((state) => ({
            sessions: {
                ...state.sessions,
                [projectId]: { status, pid },
            },
        })),

    setMany: (sessionsMap) =>
        set({ sessions: sessionsMap }),
}))
