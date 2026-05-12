import { useState, useEffect } from 'react'
import { Activity, CheckCircle2, XCircle, AlertTriangle, RefreshCw, Loader2 } from 'lucide-react'
import ValetLayout from '@/layouts/supra-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'

const CHECKS = [
    {
        key: 'valet_installed',
        label: 'Valet Installed',
        description: 'Laravel Valet is installed on the system',
    },
    {
        key: 'valet_config_exists',
        label: 'Valet Configuration',
        description: 'Valet configuration file exists',
    },
    {
        key: 'nginx_running',
        label: 'Nginx Running',
        description: 'Nginx web server is active',
    },
    {
        key: 'php_fpm_running',
        label: 'PHP-FPM Running',
        description: 'PHP-FPM process manager is active',
    },
    {
        key: 'dnsmasq_running',
        label: 'DnsMasq Running',
        description: 'DNS proxy is active',
    },
    {
        key: 'dns_resolution',
        label: 'DNS Resolution',
        description: 'Wildcard DNS is configured correctly',
    },
    {
        key: 'ssl_certificates',
        label: 'SSL Certificates',
        description: 'CA certificate for SSL is installed',
    },
    {
        key: 'folder_permissions',
        label: 'Folder Permissions',
        description: 'Valet directories have correct permissions',
    },
]

function StatusIcon({ status }) {
    if (status === 'pass') {
        return <CheckCircle2 className="h-5 w-5 text-green-500" />
    }
    if (status === 'fail') {
        return <XCircle className="h-5 w-5 text-red-500" />
    }
    return <AlertTriangle className="h-5 w-5 text-yellow-500" />
}

function StatusBadge({ status }) {
    if (status === 'pass') {
        return <Badge variant="default" className="bg-green-500 text-white">Pass</Badge>
    }
    if (status === 'fail') {
        return <Badge variant="destructive">Fail</Badge>
    }
    return <Badge variant="secondary">Warning</Badge>
}

export default function ValetDiagnostics({ isInstalled, version, diagnostics }) {
    const [results, setResults] = useState(diagnostics)
    const [isLoading, setIsLoading] = useState(false)

    const runDiagnostics = async () => {
        setIsLoading(true)
        try {
            const response = await fetch('/supra/diagnostics/run')
            const data = await response.json()
            setResults(data.diagnostics)
        } catch (error) {
            console.error('Failed to run diagnostics:', error)
        }
        setIsLoading(false)
    }

    const getCheckStatus = (key) => {
        if (!results) return 'unknown'
        if (results[key] === true) return 'pass'
        if (results[key] === false) return 'fail'
        return 'unknown'
    }

    const overallStatus = () => {
        if (!results) return 'unknown'
        const checks = Object.values(results).filter((v) => typeof v === 'boolean')
        if (checks.length === 0) return 'unknown'
        if (checks.every((v) => v === true)) return 'pass'
        if (checks.some((v) => v === true)) return 'warning'
        return 'fail'
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Diagnostics</h1>
                        <p className="text-muted-foreground">
                            Health check for your Valet development environment.
                        </p>
                    </div>
                    <Button onClick={runDiagnostics} disabled={isLoading}>
                        {isLoading ? (
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                        ) : (
                            <RefreshCw className="mr-2 h-4 w-4" />
                        )}
                        Run Diagnostics
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium">Status</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="flex items-center gap-2">
                                <StatusIcon status={overallStatus()} />
                                <span className="capitalize font-medium">{overallStatus()}</span>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium">Valet Version</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{version || 'Unknown'}</div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm font-medium">Installation</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {isInstalled ? (
                                <Badge variant="default" className="bg-green-500 text-white">Installed</Badge>
                            ) : (
                                <Badge variant="destructive">Not Found</Badge>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Activity className="h-5 w-5" />
                            Health Checks
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="space-y-4">
                            {CHECKS.map((check) => (
                                <div
                                    key={check.key}
                                    className="flex items-start justify-between rounded-lg border p-4"
                                >
                                    <div className="flex-1">
                                        <div className="flex items-center gap-3">
                                            <StatusIcon status={getCheckStatus(check.key)} />
                                            <div>
                                                <p className="font-medium">{check.label}</p>
                                                <p className="text-sm text-muted-foreground">{check.description}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <StatusBadge status={getCheckStatus(check.key)} />
                                </div>
                            ))}
                        </div>

                        {results?.raw && (
                            <Alert className="mt-6">
                                <AlertDescription className="text-xs">
                                    <strong>Raw Output:</strong>
                                    <pre className="mt-2 overflow-auto max-h-40 bg-black p-2 text-white">
                                        {results.raw}
                                    </pre>
                                </AlertDescription>
                            </Alert>
                        )}
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
