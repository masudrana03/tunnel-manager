import { useEffect } from 'react'
import { FolderGit2, Activity, CircleOff, AlertCircle } from 'lucide-react'
import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { ProjectsProvider } from '@/components/projects/projects-provider'
import { ProjectsTable } from '@/components/projects/projects-table'
import { ProjectsDialogs } from '@/components/projects/projects-dialogs'
import { useTunnelStore } from '@/stores/tunnel-store'
import { useStatusPoller } from '@/hooks/use-status-poller'
import { useTunnelActions } from '@/hooks/use-tunnel-actions'

function StatCard({ title, value, icon: Icon, className }) {
    return (
        <Card>
            <CardHeader className='flex flex-row items-center justify-between space-y-0 pb-2'>
                <CardTitle className='text-sm font-medium'>{title}</CardTitle>
                <Icon className={`h-4 w-4 text-muted-foreground ${className ?? ''}`} />
            </CardHeader>
            <CardContent>
                <div className='text-2xl font-bold'>{value}</div>
            </CardContent>
        </Card>
    )
}

export default function Dashboard({ projects, stats }) {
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
                <div className='flex flex-1 flex-col gap-6 p-6'>
                    <div>
                        <h1 className='text-2xl font-bold tracking-tight'>Dashboard</h1>
                        <p className='text-muted-foreground'>
                            Overview of all your Cloudflare tunnel projects.
                        </p>
                    </div>

                    <div className='grid gap-4 sm:grid-cols-2 lg:grid-cols-4'>
                        <StatCard title='Total Projects' value={stats.total} icon={FolderGit2} />
                        <StatCard
                            title='Running'
                            value={stats.running}
                            icon={Activity}
                            className='text-green-500'
                        />
                        <StatCard
                            title='Stopped'
                            value={stats.stopped}
                            icon={CircleOff}
                            className='text-yellow-500'
                        />
                        <StatCard
                            title='Error'
                            value={stats.error}
                            icon={AlertCircle}
                            className='text-red-500'
                        />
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
