import { useForm } from '@inertiajs/react'
import { Download, Trash2, RotateCw, Check, X, AlertTriangle } from 'lucide-react'
import { useState } from 'react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

export default function ValetInstall({ isInstalled, requirements, installerUrl }) {
    const [installing, setInstalling] = useState(false)
    const installForm = useForm()

    const handleInstall = () => {
        setInstalling(true)
        installForm.post('/valet/install/install', {
            onFinish: () => setInstalling(false),
            onSuccess: () => window.location.reload(),
        })
    }

    const handleUninstall = () => {
        if (!confirm('Are you sure you want to uninstall Valet Linux+? This will remove all configuration.')) {
            return
        }
        setInstalling(true)
        installForm.post('/valet/install/uninstall', {
            onFinish: () => setInstalling(false),
            onSuccess: () => window.location.reload(),
        })
    }

    const handleReinstall = () => {
        if (!confirm('Reinstall will uninstall and reinstall Valet. Continue?')) {
            return
        }
        setInstalling(true)
        installForm.post('/valet/install/reinstall', {
            onFinish: () => setInstalling(false),
            onSuccess: () => window.location.reload(),
        })
    }

    const requirementsList = requirements ? Object.values(requirements) : []
    const allMet = requirementsList.every((r) => r.installed)

    if (isInstalled) {
        return (
            <ValetLayout>
                <div className="flex flex-1 flex-col gap-6 p-6">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Valet Linux+</h1>
                        <p className="text-muted-foreground">Manage your Valet Linux+ installation.</p>
                    </div>

                    <Card className="border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Check className="h-5 w-5 text-green-600" />
                                Valet Linux+ is Installed
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="flex gap-3">
                            <Button variant="outline" onClick={handleReinstall} disabled={installing}>
                                <RotateCw className="mr-2 h-4 w-4" />
                                Reinstall
                            </Button>
                            <Button variant="destructive" onClick={handleUninstall} disabled={installing}>
                                <Trash2 className="mr-2 h-4 w-4" />
                                Uninstall
                            </Button>
                        </CardContent>
                    </Card>
                </div>
            </ValetLayout>
        )
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Install Valet Linux+</h1>
                    <p className="text-muted-foreground">Install and configure Valet Linux+ for local development.</p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>System Requirements</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="space-y-3">
                            {requirementsList.map((req) => (
                                <div key={req.name} className="flex items-center justify-between">
                                    <div className="flex items-center gap-3">
                                        {req.installed ? (
                                            <Check className="h-5 w-5 text-green-600" />
                                        ) : (
                                            <X className="h-5 w-5 text-red-600" />
                                        )}
                                        <div>
                                            <div className="font-medium">{req.name}</div>
                                            {req.version && (
                                                <div className="text-sm text-muted-foreground">Version: {req.version}</div>
                                            )}
                                        </div>
                                    </div>
                                    <Badge variant={req.installed ? 'default' : 'destructive'}>
                                        {req.installed ? 'Installed' : 'Missing'}
                                    </Badge>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                {!allMet && (
                    <Card className="border-yellow-200 bg-yellow-50 dark:border-yellow-900 dark:bg-yellow-950">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <AlertTriangle className="h-5 w-5 text-yellow-600" />
                                Missing Requirements
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Please install all required components before installing Valet Linux+.
                            </p>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Installation</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="mb-4 text-sm text-muted-foreground">
                            The installer will be downloaded from{' '}
                            <code className="rounded bg-muted px-1 py-0.5 text-xs">{installerUrl}</code> and
                            executed automatically.
                        </p>
                        <Button
                            variant="default"
                            size="lg"
                            onClick={handleInstall}
                            disabled={!allMet || installing}
                            className="w-full"
                        >
                            <Download className="mr-2 h-4 w-4" />
                            {installing ? 'Installing...' : 'Install Valet Linux+'}
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
