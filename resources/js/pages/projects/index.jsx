import { useEffect } from 'react'
import { Link } from '@inertiajs/react'
import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Button } from '@/components/ui/button'
import { ProjectsProvider } from '@/components/projects/projects-provider'
import { ProjectsTable } from '@/components/projects/projects-table'
import { ProjectsDialogs } from '@/components/projects/projects-dialogs'
import { useTunnelStore } from '@/stores/tunnel-store'
import { useStatusPoller } from '@/hooks/use-status-poller'
import { useTunnelActions } from '@/hooks/use-tunnel-actions'

export default function ProjectsIndex({ projects }) {
    const setMany = useTunnelStore((s) => s.setMany)
    const sessions = useTunnelStore((s) => s.sessions)

    useEffect(() => {
        const initial = {}
        projects.forEach((project) => {
            const status = project.active_session?.status ?? 'stopped'
            initial[project.id] = { status, pid: project.active_session?.pid ?? null }
        })
        setMany(initial)
    }, [])

    useStatusPoller(projects)

    const { start, stop, loading } = useTunnelActions()

    return (
        <CloudflareLayout>
            <ProjectsProvider>
                <div className='flex flex-1 flex-col gap-4 p-6 sm:gap-6'>
                    <div className='flex flex-wrap items-end justify-between gap-2'>
                        <div>
                            <h2 className='text-2xl font-bold tracking-tight'>Projects</h2>
                            <p className='text-muted-foreground'>
                                Manage your Cloudflare tunnel projects.
                            </p>
                        </div>
                        <Button asChild>
                            <Link href={route('projects.create')}>New Project</Link>
                        </Button>
                    </div>
                    <ProjectsTable
                        data={projects}
                        sessions={sessions}
                        loading={loading}
                        onStart={start}
                        onStop={stop}
                    />
                </div>
                <ProjectsDialogs />
            </ProjectsProvider>
        </CloudflareLayout>
    )
}
