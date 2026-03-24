import { useEffect } from 'react'
import axios from 'axios'
import { useTunnelStore } from '@/stores/tunnel-store'

/**
 * Polls the status endpoint for all projects every `intervalMs` milliseconds.
 *
 * @param {Array<{ id: number }>} projects
 * @param {number} intervalMs
 */
export function useStatusPoller(projects, intervalMs = 5000) {
    const setStatus = useTunnelStore((s) => s.setStatus)

    useEffect(() => {
        if (!projects?.length) return

        const poll = async () => {
            await Promise.all(
                projects.map(async (project) => {
                    try {
                        const { data } = await axios.get(
                            route('tunnels.status', { project: project.id })
                        )
                        setStatus(project.id, data.status, data.pid)
                    } catch {
                        // Silent fail — watchdog handles server-side recovery
                    }
                })
            )
        }

        const id = setInterval(poll, intervalMs)
        poll()

        return () => clearInterval(id)
    }, [projects, intervalMs])
}
