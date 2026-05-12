import { useState, useEffect } from 'react'
import { useForm } from '@inertiajs/react'
import {
    LayoutDashboard,
    Server,
    Circle,
    Loader2,
    Power,
    RotateCw,
    Shield,
    AlertTriangle,
    ArrowUpCircle,
} from 'lucide-react'
import ValetLayout from '@/layouts/supra-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Skeleton } from '@/components/ui/skeleton'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { cn } from '@/lib/utils'

function ServiceCard({ service, status, enabled }) {
    const isActive = status === 'active' || status.startsWith('active')

    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle className="text-sm font-medium capitalize">{service}</CardTitle>
                <Circle
                    className={cn(
                        'h-3 w-3 fill-current',
                        isActive ? 'text-green-500' : 'text-gray-400',
                    )}
                />
            </CardHeader>
            <CardContent>
                <div className="flex items-center justify-between">
                    <span
                        className={cn(
                            'text-xs font-medium uppercase',
                            isActive ? 'text-green-600' : 'text-muted-foreground',
                        )}
                    >
                        {status.replace('active', 'Running')}
                    </span>
                    {enabled && (
                        <Badge variant="secondary" className="text-xs">
                            Enabled
                        </Badge>
                    )}
                </div>
            </CardContent>
        </Card>
    )
}

export default function ValetDashboard({ isInstalled, version, domain, services }) {
    const [loadingAction, setLoadingAction] = useState(null)
    const [updateInfo, setUpdateInfo] = useState(null)
    const [updateLoading, setUpdateLoading] = useState(true)
    const [updating, setUpdating] = useState(false)
    const [driverInfo, setDriverInfo] = useState(null)
    const [driverLoading, setDriverLoading] = useState(true)

    // Provide safe defaults for props
    const installed = isInstalled ?? true
    const valetVersion = version ?? 'Unknown'
    const valetDomain = domain ?? 'test'
    const serviceList = Array.isArray(services) ? services : []

    useEffect(() => {
        fetch('/supra/check-update')
            .then((r) => r.json())
            .then((data) => {
                setUpdateInfo(data)
                setUpdateLoading(false)
            })
            .catch(() => setUpdateLoading(false))
    }, [])

    useEffect(() => {
        fetch('/supra/driver-info')
            .then((r) => r.json())
            .then((data) => {
                setDriverInfo(data)
                setDriverLoading(false)
            })
            .catch(() => setDriverLoading(false))
    }, [])

    const handleUpdate = () => {
        setUpdating(true)
        fetch('/supra/update', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
        })
            .then((r) => r.json())
            .then(() => {
                setUpdating(false)
                return fetch('/supra/check-update').then((r) => r.json())
            })
            .then((data) => setUpdateInfo(data))
            .catch(() => setUpdating(false))
    }

    const startForm = useForm()
    const stopForm = useForm()
    const restartForm = useForm()

    const handleStart = () => {
        setLoadingAction('start')
        startForm.post('/supra/start', {
            onFinish: () => setLoadingAction(null),
        })
    }

    const handleStop = () => {
        setLoadingAction('stop')
        stopForm.post('/supra/stop', {
            onFinish: () => setLoadingAction(null),
        })
    }

    const handleRestart = () => {
        setLoadingAction('restart')
        restartForm.post('/supra/restart', {
            onFinish: () => setLoadingAction(null),
        })
    }

    if (!installed) {
        return (
            <ValetLayout>
                <div className="flex flex-1 flex-col gap-6 p-6">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Valet</h1>
                        <p className="text-muted-foreground">
                            Manage your local development environment.
                        </p>
                    </div>

                    <Card className="border-yellow-200 bg-yellow-50 dark:border-yellow-900 dark:bg-yellow-950">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <AlertTriangle className="h-5 w-5 text-yellow-600" />
                                Valet Not Installed
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Laravel Valet Linux+ is not installed on this system. Please install it
                                to use these features.
                            </p>
                            <pre className="mt-4 rounded bg-black p-3 text-xs text-white">
                                composer global require laravel/valet
                                <br />
                                valet install
                            </pre>
                        </CardContent>
                    </Card>
                </div>
            </ValetLayout>
        )
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Valet Dashboard</h1>
                        <p className="text-muted-foreground">
                            Manage your local development environment services.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="default"
                            size="sm"
                            onClick={handleStart}
                            disabled={loadingAction !== null}
                        >
                            {loadingAction === 'start' ? (
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            ) : (
                                <Power className="mr-2 h-4 w-4" />
                            )}
                            Start All
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={handleStop}
                            disabled={loadingAction !== null}
                        >
                            {loadingAction === 'stop' ? (
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            ) : (
                                <Power className="mr-2 h-4 w-4" />
                            )}
                            Stop All
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={handleRestart}
                            disabled={loadingAction !== null}
                        >
                            {loadingAction === 'restart' ? (
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            ) : (
                                <RotateCw className="mr-2 h-4 w-4" />
                            )}
                            Restart
                        </Button>
                    </div>
                </div>

                {/* Info Cards */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Version</CardTitle>
                            <Shield className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{valetVersion}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Domain</CardTitle>
                            <Server className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">.{valetDomain}</div>
                        </CardContent>
                    </Card>
                </div>

                {/* Updates */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-sm font-medium">
                            <ArrowUpCircle className="h-4 w-4 text-muted-foreground" />
                            Valet Updates
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {updateLoading ? (
                            <Skeleton className="h-8 w-full" />
                        ) : updateInfo && !updateInfo.error ? (
                            <div className="flex items-center justify-between">
                                <div className="text-sm">
                                    <span className="text-muted-foreground">Current: </span>
                                    <span className="font-mono">{updateInfo.current}</span>
                                    {updateInfo.latest && (
                                        <>
                                            <span className="text-muted-foreground ml-2">Latest: </span>
                                            <span className="font-mono">{updateInfo.latest}</span>
                                        </>
                                    )}
                                </div>
                                {updateInfo.isLatest ? (
                                    <Badge variant="outline" className="text-green-600">
                                        Up to date
                                    </Badge>
                                ) : (
                                    <Button size="sm" onClick={handleUpdate} disabled={updating}>
                                        {updating ? (
                                            <>
                                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                Updating...
                                            </>
                                        ) : (
                                            'Update Now'
                                        )}
                                    </Button>
                                )}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Unable to check for updates
                            </p>
                        )}
                    </CardContent>
                </Card>

                {/* Service Status */}
                <div>
                    <h2 className="mb-4 text-lg font-semibold">Service Status</h2>
                    {serviceList.length === 0 ? (
                        <Alert>
                            <AlertDescription>
                                No service status information available. Make sure Valet is installed and running.
                            </AlertDescription>
                        </Alert>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {serviceList.map((s) => (
                                <ServiceCard
                                    key={s.service}
                                    service={s.service}
                                    status={s.status}
                                    enabled={s.enabled}
                                />
                            ))}
                        </div>
                    )}
                </div>

                {/* System Info */}
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium">System Info</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {driverLoading ? (
                            <div className="space-y-2">
                                <Skeleton className="h-4 w-full" />
                                <Skeleton className="h-4 w-3/4" />
                            </div>
                        ) : driverInfo && !driverInfo.error ? (
                            <dl className="space-y-1 text-sm">
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">Driver</dt>
                                    <dd className="font-mono">{driverInfo.driver}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">PHP</dt>
                                    <dd className="font-mono">{driverInfo.phpVersion}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">PHP Binary</dt>
                                    <dd className="max-w-[200px] truncate font-mono text-xs">
                                        {driverInfo.php}
                                    </dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">Nginx</dt>
                                    <dd className="font-mono">{driverInfo.nginxVersion}</dd>
                                </div>
                            </dl>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Unable to load driver info
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
