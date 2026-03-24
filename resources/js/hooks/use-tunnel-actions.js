import { useState } from 'react'
import axios from 'axios'
import { toast } from 'sonner'
import { useTunnelStore } from '@/stores/tunnel-store'

/**
 * Provides start/stop actions for tunnel projects.
 * Returns { start, stop, loading } where loading is a Record<projectId, boolean>.
 */
export function useTunnelActions() {
    const [loading, setLoading] = useState({})
    const setStatus = useTunnelStore((s) => s.setStatus)

    const setProjectLoading = (id, value) =>
        setLoading((prev) => ({ ...prev, [id]: value }))

    const start = async (project) => {
        setProjectLoading(project.id, true)
        try {
            const { data } = await axios.post(
                route('tunnels.start', { project: project.id })
            )
            setStatus(project.id, data.status, data.pid)
            toast.success(`${project.name} tunnel started.`)
        } catch {
            toast.error(`Failed to start ${project.name}.`)
        } finally {
            setProjectLoading(project.id, false)
        }
    }

    const stop = async (project) => {
        setProjectLoading(project.id, true)
        try {
            await axios.post(route('tunnels.stop', { project: project.id }))
            setStatus(project.id, 'stopped', null)
            toast.success(`${project.name} tunnel stopped.`)
        } catch {
            toast.error(`Failed to stop ${project.name}.`)
        } finally {
            setProjectLoading(project.id, false)
        }
    }

    return { start, stop, loading }
}
