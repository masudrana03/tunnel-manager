import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import { Network, Plus, Loader2, Lock, Unlock, Trash2 } from 'lucide-react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'

export default function ValetProxies({ proxies = [] }) {
    const [dialogOpen, setDialogOpen] = useState(false)
    const [loadingAction, setLoadingAction] = useState(null)

    const form = useForm({
        name: '',
        url: '',
    })

    const handleProxy = (e) => {
        e.preventDefault()
        setLoadingAction('proxy')
        form.post('/valet/proxies/proxy', {
            onSuccess: () => {
                setDialogOpen(false)
                form.reset()
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleUnproxy = (name) => {
        if (! confirm(`Are you sure you want to remove proxy "${name}"?`)) {
            return
        }
        setLoadingAction(`unproxy-${name}`)
        form.post('/valet/proxies/unproxy', {
            data: { name },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleSecure = (name) => {
        setLoadingAction(`secure-${name}`)
        form.post('/valet/proxies/secure', {
            data: { name },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleUnsecure = (name) => {
        if (! confirm(`Are you sure you want to remove SSL from "${name}"?`)) {
            return
        }
        setLoadingAction(`unsecure-${name}`)
        form.post('/valet/proxies/unsecure', {
            data: { name },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Proxies</h1>
                        <p className="text-muted-foreground">
                            Manage proxied services (Elasticsearch, Redis, etc.).
                        </p>
                    </div>
                    <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                        <DialogTrigger asChild>
                            <Button size="sm">
                                <Plus className="mr-2 h-4 w-4" />
                                Add Proxy
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Add Proxy</DialogTitle>
                                <DialogDescription>
                                    Proxy a service to a local domain.
                                </DialogDescription>
                            </DialogHeader>
                            <form onSubmit={handleProxy}>
                                <div className="space-y-4 py-4">
                                    <div className="space-y-2">
                                        <Label htmlFor="proxy-name">Proxy Name</Label>
                                        <Input
                                            id="proxy-name"
                                            placeholder="elasticsearch"
                                            value={form.data.name}
                                            onChange={(e) => form.setData('name', e.target.value)}
                                            disabled={loadingAction === 'proxy'}
                                        />
                                        {form.errors.name && (
                                            <p className="text-sm text-red-500">{form.errors.name}</p>
                                        )}
                                        <p className="text-xs text-muted-foreground">
                                            Lowercase letters, numbers, and hyphens only.
                                        </p>
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="proxy-url">Target URL</Label>
                                        <Input
                                            id="proxy-url"
                                            placeholder="http://localhost:9200"
                                            value={form.data.url}
                                            onChange={(e) => form.setData('url', e.target.value)}
                                            disabled={loadingAction === 'proxy'}
                                        />
                                        {form.errors.url && (
                                            <p className="text-sm text-red-500">{form.errors.url}</p>
                                        )}
                                    </div>
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setDialogOpen(false)}
                                        disabled={loadingAction === 'proxy'}
                                    >
                                        Cancel
                                    </Button>
                                    <Button type="submit" disabled={loadingAction === 'proxy'}>
                                        {loadingAction === 'proxy' ? (
                                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                        ) : (
                                            <Plus className="mr-2 h-4 w-4" />
                                        )}
                                        Add Proxy
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Network className="h-5 w-5" />
                            Proxies ({proxies.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {proxies.length === 0 ? (
                            <Alert>
                                <AlertDescription>
                                    No proxies found. Add a proxy to forward requests to external services.
                                </AlertDescription>
                            </Alert>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Target URL</TableHead>
                                        <TableHead>SSL</TableHead>
                                        <TableHead className="text-right">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {proxies.map((proxy) => (
                                        <TableRow key={proxy.name}>
                                            <TableCell className="font-medium">
                                                {proxy.name}.test
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {proxy.url}
                                            </TableCell>
                                            <TableCell>
                                                {proxy.secured ? (
                                                    <Badge variant="secondary" className="gap-1">
                                                        <Lock className="h-3 w-3" />
                                                        Secured
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="outline" className="gap-1">
                                                        <Unlock className="h-3 w-3" />
                                                        HTTP
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-1">
                                                    {proxy.secured ? (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleUnsecure(proxy.name)}
                                                            disabled={loadingAction === `unsecure-${proxy.name}`}
                                                            title="Remove SSL"
                                                        >
                                                            {loadingAction === `unsecure-${proxy.name}` ? (
                                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                            ) : (
                                                                <Unlock className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                    ) : (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleSecure(proxy.name)}
                                                            disabled={loadingAction === `secure-${proxy.name}`}
                                                            title="Add SSL"
                                                        >
                                                            {loadingAction === `secure-${proxy.name}` ? (
                                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                            ) : (
                                                                <Lock className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                    )}
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => handleUnproxy(proxy.name)}
                                                        disabled={loadingAction === `unproxy-${proxy.name}`}
                                                        title="Remove proxy"
                                                    >
                                                        {loadingAction === `unproxy-${proxy.name}` ? (
                                                            <Loader2 className="h-4 w-4 animate-spin" />
                                                        ) : (
                                                            <Trash2 className="h-4 w-4" />
                                                        )}
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
