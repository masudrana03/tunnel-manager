import { useState } from 'react'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { Play, Square, ArrowLeftRight, Loader2, Cable, Plus } from 'lucide-react'
import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { ProjectSwitcherDialog } from '@/components/tunnels/project-switcher-dialog'
import { SetupWizardModal } from '@/components/tunnels/setup-wizard-modal'

function StatusBadge({ isActive }) {
    return isActive ? (
        <Badge className='bg-green-500/15 text-green-600 border-green-500/30'>
            <span className='mr-1.5 h-1.5 w-1.5 rounded-full bg-green-500 inline-block' />
            Running
        </Badge>
    ) : (
        <Badge variant='secondary'>
            <span className='mr-1.5 h-1.5 w-1.5 rounded-full bg-muted-foreground inline-block' />
            Stopped
        </Badge>
    )
}

export default function TunnelsIndex({ configs: initialConfigs, projects }) {
    const [configs, setConfigs] = useState(initialConfigs)
    const [loading, setLoading] = useState({})
    const [switcherOpen, setSwitcherOpen] = useState(false)
    const [activeConfig, setActiveConfig] = useState(null)
    const [wizardOpen, setWizardOpen] = useState(false)

    const updateConfig = (id, patch) => {
        setConfigs((prev) => prev.map((c) => (c.id === id ? { ...c, ...patch } : c)))
    }

    const handleStart = async (config) => {
        setLoading((prev) => ({ ...prev, [config.id]: true }))
        try {
            const { data } = await axios.post(route('tunnel-configs.start', config.id))
            updateConfig(config.id, { is_active: true, pid: data.pid })
            toast.success(`${config.label} started`)
        } catch {
            toast.error(`Failed to start ${config.label}`)
        } finally {
            setLoading((prev) => ({ ...prev, [config.id]: false }))
        }
    }

    const handleStop = async (config) => {
        setLoading((prev) => ({ ...prev, [config.id]: true }))
        try {
            await axios.post(route('tunnel-configs.stop', config.id))
            updateConfig(config.id, { is_active: false, pid: null })
            toast.success(`${config.label} stopped`)
        } catch {
            toast.error(`Failed to stop ${config.label}`)
        } finally {
            setLoading((prev) => ({ ...prev, [config.id]: false }))
        }
    }

    const openSwitcher = (config) => {
        setActiveConfig(config)
        setSwitcherOpen(true)
    }

    const handleSwitched = () => {
        router.reload({ only: ['configs'] })
    }

    return (
        <CloudflareLayout>
            <div className='flex flex-1 flex-col gap-6 p-6'>
                <div className='flex items-start justify-between'>
                    <div>
                        <h1 className='text-2xl font-bold tracking-tight'>Tunnel Configs</h1>
                        <p className='text-muted-foreground'>
                            Manage named Cloudflare tunnels and their active projects.
                        </p>
                    </div>
                    <Button onClick={() => setWizardOpen(true)}>
                        <Plus className='mr-1.5 h-4 w-4' />
                        Add Tunnel
                    </Button>
                </div>

                {configs.length === 0 ? (
                    <div className='flex flex-col items-center justify-center rounded-lg border border-dashed p-12 text-center'>
                        <Cable className='h-10 w-10 text-muted-foreground mb-3' />
                        <p className='font-medium'>No tunnel configs yet</p>
                        <p className='text-sm text-muted-foreground mt-1 mb-4'>
                            Add a tunnel to get started.
                        </p>
                        <Button onClick={() => setWizardOpen(true)}>
                            <Plus className='mr-1.5 h-4 w-4' />
                            Add Tunnel
                        </Button>
                    </div>
                ) : (
                    <div className='grid gap-4 sm:grid-cols-2'>
                        {configs.map((config) => (
                            <Card key={config.id}>
                                <CardHeader className='pb-3'>
                                    <div className='flex items-start justify-between'>
                                        <div>
                                            <CardTitle className='text-base'>{config.label}</CardTitle>
                                            <CardDescription className='font-mono text-xs mt-0.5'>
                                                {config.domain}
                                            </CardDescription>
                                        </div>
                                        <StatusBadge isActive={config.is_active} />
                                    </div>
                                </CardHeader>
                                <CardContent className='space-y-3'>
                                    <div className='text-sm'>
                                        <span className='text-muted-foreground'>Active project: </span>
                                        <span className='font-medium'>
                                            {config.active_project?.name ?? (
                                                <span className='text-muted-foreground italic'>None</span>
                                            )}
                                        </span>
                                    </div>
                                    <div className='flex gap-2'>
                                        {config.is_active ? (
                                            <Button
                                                size='sm'
                                                variant='outline'
                                                onClick={() => handleStop(config)}
                                                disabled={!!loading[config.id]}
                                            >
                                                {loading[config.id] ? (
                                                    <Loader2 className='mr-1.5 h-3.5 w-3.5 animate-spin' />
                                                ) : (
                                                    <Square className='mr-1.5 h-3.5 w-3.5' />
                                                )}
                                                Stop
                                            </Button>
                                        ) : (
                                            <Button
                                                size='sm'
                                                onClick={() => handleStart(config)}
                                                disabled={!!loading[config.id]}
                                            >
                                                {loading[config.id] ? (
                                                    <Loader2 className='mr-1.5 h-3.5 w-3.5 animate-spin' />
                                                ) : (
                                                    <Play className='mr-1.5 h-3.5 w-3.5' />
                                                )}
                                                Start
                                            </Button>
                                        )}
                                        <Button
                                            size='sm'
                                            variant='outline'
                                            onClick={() => openSwitcher(config)}
                                        >
                                            <ArrowLeftRight className='mr-1.5 h-3.5 w-3.5' />
                                            Switch Project
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>

            <ProjectSwitcherDialog
                open={switcherOpen}
                onOpenChange={setSwitcherOpen}
                config={activeConfig}
                projects={projects}
                onSwitched={handleSwitched}
            />

            <SetupWizardModal open={wizardOpen} onOpenChange={setWizardOpen} />
        </CloudflareLayout>
    )
}
