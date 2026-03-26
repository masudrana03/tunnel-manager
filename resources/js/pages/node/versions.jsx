import { useState } from 'react'
import { router, useForm } from '@inertiajs/react'
import NodeLayout from '@/layouts/node-layout'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { AlertTriangle, Plus, Trash2 } from 'lucide-react'

export default function NodeVersions({ versions, nvmInstalled }) {
    const [loadingAction, setLoadingAction] = useState(null)

    const installForm = useForm({ version: '' })

    const handleInstall = (e) => {
        e.preventDefault()
        installForm.post(route('node.versions.install'), {
            onSuccess: () => {
                installForm.reset()
                router.reload()
            },
        })
    }

    const handleSetDefault = (version) => {
        setLoadingAction(`default-${version}`)
        router.post(route('node.versions.default'), { version }, {
            onSuccess: () => router.reload(),
            onError: () => setLoadingAction(null),
            onFinish: () => setLoadingAction(null),
        })
    }

    const handleUninstall = (version) => {
        setLoadingAction(`uninstall-${version}`)
        axios.delete(route('node.versions.destroy', { version }))
            .then(() => router.reload())
            .finally(() => setLoadingAction(null))
    }

    return (
        <NodeLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Node Versions</h1>
                    <p className="text-muted-foreground">Install and manage Node.js versions via nvm.</p>
                </div>

                {!nvmInstalled && (
                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertTitle>nvm Not Installed</AlertTitle>
                        <AlertDescription>
                            nvm is required to manage Node.js versions. Install it from{' '}
                            <a href="https://github.com/nvm-sh/nvm" className="underline" target="_blank" rel="noreferrer">
                                github.com/nvm-sh/nvm
                            </a>.
                        </AlertDescription>
                    </Alert>
                )}

                <Card className="max-w-sm">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Plus className="h-5 w-5" />
                            Install Version
                        </CardTitle>
                        <CardDescription>
                            Enter a version (e.g. <code>20</code>, <code>18.19.0</code>, <code>lts/iron</code>).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleInstall} className="flex gap-2">
                            <div className="flex-1">
                                <Label htmlFor="install-version" className="sr-only">Version</Label>
                                <Input
                                    id="install-version"
                                    value={installForm.data.version}
                                    onChange={(e) => installForm.setData('version', e.target.value)}
                                    placeholder="20 or 18.19.0 or lts/iron"
                                    disabled={!nvmInstalled || installForm.processing}
                                />
                                {installForm.errors.version && (
                                    <p className="mt-1 text-sm text-destructive">{installForm.errors.version}</p>
                                )}
                            </div>
                            <Button type="submit" disabled={!nvmInstalled || installForm.processing}>
                                {installForm.processing ? 'Installing…' : 'Install'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Version</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="w-40 text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {versions.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={3} className="py-8 text-center text-muted-foreground">
                                        No versions installed.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                versions.map((v) => (
                                    <TableRow key={v.version}>
                                        <TableCell className="font-mono font-medium">
                                            {v.version}
                                        </TableCell>
                                        <TableCell>
                                            {v.current && (
                                                <Badge variant="outline" className="border-green-500 text-green-600">
                                                    Current
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex items-center justify-end gap-1">
                                                {!v.current && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={loadingAction === `default-${v.version}`}
                                                        onClick={() => handleSetDefault(v.version)}
                                                    >
                                                        {loadingAction === `default-${v.version}` ? 'Switching…' : 'Use'}
                                                    </Button>
                                                )}
                                                <AlertDialog>
                                                    <AlertDialogTrigger asChild>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            title="Uninstall"
                                                            disabled={v.current}
                                                        >
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </AlertDialogTrigger>
                                                    <AlertDialogContent>
                                                        <AlertDialogHeader>
                                                            <AlertDialogTitle>Uninstall Node {v.version}</AlertDialogTitle>
                                                            <AlertDialogDescription>
                                                                Are you sure you want to uninstall Node.js {v.version}? This cannot be undone.
                                                            </AlertDialogDescription>
                                                        </AlertDialogHeader>
                                                        <AlertDialogFooter>
                                                            <AlertDialogCancel>Cancel</AlertDialogCancel>
                                                            <AlertDialogAction
                                                                className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                                onClick={() => handleUninstall(v.version)}
                                                                disabled={loadingAction === `uninstall-${v.version}`}
                                                            >
                                                                {loadingAction === `uninstall-${v.version}` ? 'Uninstalling…' : 'Uninstall'}
                                                            </AlertDialogAction>
                                                        </AlertDialogFooter>
                                                    </AlertDialogContent>
                                                </AlertDialog>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </NodeLayout>
    )
}
