import { useState } from 'react'
import { router, usePage, Link } from '@inertiajs/react'
import MysqlLayout from '@/layouts/mysql-layout'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import { AlertTriangle, Play, Square, RotateCcw, Server, Database, ShieldAlert } from 'lucide-react'

export default function MysqlOverview({ installed, status, version, connection }) {
    const [loading, setLoading] = useState(null)
    const [showSudoDialog, setShowSudoDialog] = useState(false)
    const { hasSudoPassword } = usePage().props

    const handleService = (action) => {
        if (!hasSudoPassword) {
            setShowSudoDialog(true)
            return
        }
        setLoading(action)
        router.post(route(`mysql.service.${action}`), {}, {
            onFinish: () => setLoading(null),
        })
    }

    const statusColor = {
        running: 'bg-green-500',
        stopped: 'bg-red-500',
        unknown: 'bg-yellow-500',
    }[status] ?? 'bg-gray-400'

    const statusLabel = {
        running: 'Running',
        stopped: 'Stopped',
        unknown: 'Unknown',
    }[status] ?? 'Unknown'

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">MySQL Manager</h1>
                    <p className="text-muted-foreground">Manage your local MySQL server.</p>
                </div>

                {!installed && (
                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertTitle>MySQL Not Installed</AlertTitle>
                        <AlertDescription>
                            MySQL is not installed or not found in PATH. Install MySQL to use this feature.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Status</CardDescription>
                            <CardTitle className="flex items-center gap-2 text-lg">
                                <span className={`h-2.5 w-2.5 rounded-full ${statusColor}`} />
                                {statusLabel}
                            </CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Version</CardDescription>
                            <CardTitle className="text-lg">{version ?? '—'}</CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Connection</CardDescription>
                            <CardTitle className="text-lg">
                                {connection ? `${connection.host}:${connection.port}` : 'Not configured'}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Server className="h-5 w-5" />
                            Service Control
                        </CardTitle>
                        <CardDescription>Start, stop, or restart the MySQL service.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-3">
                        <Button
                            variant="outline"
                            disabled={!installed || loading !== null}
                            onClick={() => handleService('start')}
                        >
                            <Play className="mr-2 h-4 w-4" />
                            {loading === 'start' ? 'Starting…' : 'Start'}
                        </Button>
                        <Button
                            variant="outline"
                            disabled={!installed || loading !== null}
                            onClick={() => handleService('stop')}
                        >
                            <Square className="mr-2 h-4 w-4" />
                            {loading === 'stop' ? 'Stopping…' : 'Stop'}
                        </Button>
                        <Button
                            variant="outline"
                            disabled={!installed || loading !== null}
                            onClick={() => handleService('restart')}
                        >
                            <RotateCcw className="mr-2 h-4 w-4" />
                            {loading === 'restart' ? 'Restarting…' : 'Restart'}
                        </Button>
                    </CardContent>
                </Card>

                {connection && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Database className="h-5 w-5" />
                                Connection Details
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid grid-cols-2 gap-2 text-sm">
                                <dt className="text-muted-foreground">Host</dt>
                                <dd className="font-mono">{connection.host}</dd>
                                <dt className="text-muted-foreground">Port</dt>
                                <dd className="font-mono">{connection.port}</dd>
                                <dt className="text-muted-foreground">User</dt>
                                <dd className="font-mono">{connection.username}</dd>
                            </dl>
                        </CardContent>
                    </Card>
                )}
            </div>

            <Dialog open={showSudoDialog} onOpenChange={setShowSudoDialog}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <ShieldAlert className="h-5 w-5 text-amber-500" />
                            Sudo Password Required
                        </DialogTitle>
                        <DialogDescription>
                            Starting, stopping, or restarting the MySQL service requires elevated
                            privileges. Save your sudo password in{' '}
                            <strong>Settings → System</strong>, then try again.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter showCloseButton>
                        <Link href={route('settings.system')}>
                            <Button onClick={() => setShowSudoDialog(false)}>
                                Go to Settings
                            </Button>
                        </Link>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </MysqlLayout>
    )
}
