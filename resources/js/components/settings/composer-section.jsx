import { useState, useEffect, useRef } from 'react'
import { toast } from 'sonner'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import { Loader2, Trash2, RefreshCw } from 'lucide-react'

export function ComposerSection({ initialStatus, onStatusUpdate }) {
    const [status, setStatus] = useState(initialStatus)
    const [packages, setPackages] = useState([])
    const [loadingPackages, setLoadingPackages] = useState(false)
    const [installing, setInstalling] = useState(false)
    const [reinstalling, setReinstalling] = useState(false)
    const [logOutput, setLogOutput] = useState([])
    const [showLogs, setShowLogs] = useState(false)
    const [removing, setRemoving] = useState(null)
    const [packageToRemove, setPackageToRemove] = useState('')
    const eventSourceRef = useRef(null)

    useEffect(() => {
        loadPackages()
        return () => {
            if (eventSourceRef.current) {
                eventSourceRef.current.close()
            }
        }
    }, [])

    const loadPackages = async () => {
        setLoadingPackages(true)
        try {
            const { data } = await axios.get(route('settings.php-composer.packages'))
            setPackages(data.packages || [])
        } catch {
            toast.error('Failed to load packages')
        } finally {
            setLoadingPackages(false)
        }
    }

    const handleInstall = async () => {
        if (installing) return

        setInstalling(true)
        setShowLogs(true)
        setLogOutput([])

        if (eventSourceRef.current) {
            eventSourceRef.current.close()
        }

        eventSourceRef.current = new EventSource(route('settings.php-composer.install'))

        eventSourceRef.current.onmessage = (event) => {
            const data = event.data
            if (data === '__done__') {
                eventSourceRef.current.close()
                setInstalling(false)
                toast.success('Composer install completed')
                onStatusUpdate?.()
            } else if (data.startsWith('__error__:')) {
                eventSourceRef.current.close()
                setInstalling(false)
                const errorMsg = data.replace('__error__:', '')
                toast.error(errorMsg || 'Composer install failed')
            } else {
                setLogOutput((prev) => [...prev, data])
            }
        }

        eventSourceRef.current.onerror = () => {
            eventSourceRef.current.close()
            setInstalling(false)
            toast.error('Connection lost during install')
        }
    }

    const handleReinstall = async () => {
        if (reinstalling) return

        setReinstalling(true)
        setShowLogs(true)
        setLogOutput([])

        if (eventSourceRef.current) {
            eventSourceRef.current.close()
        }

        eventSourceRef.current = new EventSource(route('settings.php-composer.reinstall'))

        eventSourceRef.current.onmessage = (event) => {
            const data = event.data
            if (data === '__done__') {
                eventSourceRef.current.close()
                setReinstalling(false)
                toast.success('Composer reinstall completed')
                loadPackages()
                onStatusUpdate?.()
            } else if (data.startsWith('__error__:')) {
                eventSourceRef.current.close()
                setReinstalling(false)
                const errorMsg = data.replace('__error__:', '')
                toast.error(errorMsg || 'Composer reinstall failed')
            } else {
                setLogOutput((prev) => [...prev, data])
            }
        }

        eventSourceRef.current.onerror = () => {
            eventSourceRef.current.close()
            setReinstalling(false)
            toast.error('Connection lost during reinstall')
        }
    }

    const handleRemove = async (packageName) => {
        if (removing) return

        setRemoving(packageName)
        try {
            const { data } = await axios.post(route('settings.php-composer.remove'), { package: packageName })
            if (data.success) {
                toast.success(data.message)
                loadPackages()
                onStatusUpdate?.()
            } else {
                toast.error(data.message || 'Failed to remove package')
            }
        } catch {
            toast.error('Failed to remove package')
        } finally {
            setRemoving(null)
        }
    }

    const handleRemoveSubmit = async (e) => {
        e.preventDefault()
        const pkg = packageToRemove.trim()
        if (!pkg) return

        setRemoving(pkg)
        setPackageToRemove('')
        try {
            const { data } = await axios.post(route('settings.php-composer.remove'), { package: pkg })
            if (data.success) {
                toast.success(data.message)
                loadPackages()
                onStatusUpdate?.()
            } else {
                toast.error(data.message || 'Failed to remove package')
            }
        } catch {
            toast.error('Failed to remove package')
        } finally {
            setRemoving(null)
        }
    }

    const isWorking = installing || reinstalling

    return (
        <div className="space-y-6">
            {/* Composer Version */}
            <div className="flex items-center justify-between">
                <div>
                    <Label>Composer Version</Label>
                    <p className="text-xs text-muted-foreground mt-1">
                        Currently installed Composer version
                    </p>
                </div>
                <Badge variant="outline">v{status.composer_version}</Badge>
            </div>

            {/* Actions */}
            <div className="flex flex-wrap gap-3">
                <Button onClick={handleInstall} disabled={isWorking}>
                    {installing ? (
                        <>
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            Installing...
                        </>
                    ) : (
                        'Install'
                    )}
                </Button>
                <Button variant="outline" onClick={handleReinstall} disabled={isWorking}>
                    {reinstalling ? (
                        <>
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            Reinstalling...
                        </>
                    ) : (
                        <>
                            <RefreshCw className="mr-2 h-4 w-4" />
                            Reinstall All
                        </>
                    )}
                </Button>
                <Button variant="outline" onClick={loadPackages} disabled={loadingPackages || isWorking}>
                    {loadingPackages ? (
                        <>
                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                            Loading...
                        </>
                    ) : (
                        'Refresh Packages'
                    )}
                </Button>
            </div>

            {/* Live Log Output */}
            {showLogs && (logOutput.length > 0 || isWorking) && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm flex items-center justify-between">
                            <span>Output</span>
                            {isWorking && <Loader2 className="h-4 w-4 animate-spin" />}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <pre className="text-xs bg-muted p-3 rounded overflow-auto max-h-64 font-mono">
                            {logOutput.length > 0 ? logOutput.join('\n') : 'Waiting for output...'}
                        </pre>
                    </CardContent>
                </Card>
            )}

            {/* Remove Package Form */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-sm">Remove Package</CardTitle>
                </CardHeader>
                <CardContent>
                    <form onSubmit={handleRemoveSubmit} className="flex gap-2">
                        <Input
                            placeholder="vendor/package"
                            value={packageToRemove}
                            onChange={(e) => setPackageToRemove(e.target.value)}
                            disabled={isWorking}
                        />
                        <Button type="submit" variant="destructive" disabled={isWorking || !packageToRemove.trim()}>
                            {removing === packageToRemove.trim() ? (
                                <Loader2 className="h-4 w-4 animate-spin" />
                            ) : (
                                'Remove'
                            )}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            {/* Installed Packages Table */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-sm">Installed Packages</CardTitle>
                </CardHeader>
                <CardContent>
                    {loadingPackages ? (
                        <div className="flex items-center justify-center py-8">
                            <Loader2 className="h-6 w-6 animate-spin text-muted-foreground" />
                        </div>
                    ) : packages.length > 0 ? (
                        <div className="max-h-96 overflow-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Package</TableHead>
                                        <TableHead>Version</TableHead>
                                        <TableHead className="w-20">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {packages.map((pkg) => (
                                        <TableRow key={pkg.name}>
                                            <TableCell className="font-mono text-xs">{pkg.name}</TableCell>
                                            <TableCell>
                                                <Badge variant="secondary" className="text-xs">
                                                    {pkg.version}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() => handleRemove(pkg.name)}
                                                    disabled={isWorking || removing === pkg.name}
                                                >
                                                    {removing === pkg.name ? (
                                                        <Loader2 className="h-4 w-4 animate-spin" />
                                                    ) : (
                                                        <Trash2 className="h-4 w-4" />
                                                    )}
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    ) : (
                        <div className="text-sm text-muted-foreground py-8 text-center">
                            No packages found. Run composer install to install dependencies.
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    )
}
