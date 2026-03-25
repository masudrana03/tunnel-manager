import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import {
    Folder,
    FolderOpen,
    Link2,
    Unlink,
    Lock,
    Unlock,
    Trash2,
    Plus,
    Loader2,
} from 'lucide-react'
import AppLayout from '@/layouts/app-layout'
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

export default function ValetSites({ linkedSites, parkedPaths }) {
    // Ensure we have arrays even if props are undefined
    const sites = Array.isArray(linkedSites) ? linkedSites : []
    const paths = Array.isArray(parkedPaths) ? parkedPaths : []
    const [linkDialogOpen, setLinkDialogOpen] = useState(false)
    const [parkDialogOpen, setParkDialogOpen] = useState(false)
    const [loadingAction, setLoadingAction] = useState(null)

    const linkForm = useForm({
        name: '',
        path: '',
    })

    const parkForm = useForm({
        path: '',
    })

    const handleLink = (e) => {
        e.preventDefault()
        setLoadingAction('link')
        linkForm.post('/valet/sites/link', {
            onSuccess: () => {
                setLinkDialogOpen(false)
                linkForm.reset()
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleUnlink = (name) => {
        if (! confirm(`Are you sure you want to unlink "${name}"?`)) {
            return
        }
        setLoadingAction(`unlink-${name}`)
        linkForm.post('/valet/sites/unlink', {
            data: { name },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handlePark = (e) => {
        e.preventDefault()
        setLoadingAction('park')
        parkForm.post('/valet/sites/park', {
            onSuccess: () => {
                setParkDialogOpen(false)
                parkForm.reset()
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleForget = (path) => {
        if (! confirm(`Are you sure you want to forget "${path}"?`)) {
            return
        }
        setLoadingAction(`forget-${path}`)
        parkForm.post('/valet/sites/forget', {
            data: { path },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    return (
        <AppLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Valet Sites</h1>
                        <p className="text-muted-foreground">
                            Manage your linked sites and parked paths.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Dialog open={parkDialogOpen} onOpenChange={setParkDialogOpen}>
                            <DialogTrigger asChild>
                                <Button variant="outline" size="sm">
                                    <Folder className="mr-2 h-4 w-4" />
                                    Park Path
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>Park Directory</DialogTitle>
                                    <DialogDescription>
                                        Park a directory to auto-serve all subdirectories as sites.
                                    </DialogDescription>
                                </DialogHeader>
                                <form onSubmit={handlePark}>
                                    <div className="space-y-4 py-4">
                                        <div className="space-y-2">
                                            <Label htmlFor="park-path">Directory Path</Label>
                                            <Input
                                                id="park-path"
                                                placeholder="/home/user/code"
                                                value={parkForm.data.path}
                                                onChange={(e) => parkForm.setData('path', e.target.value)}
                                                disabled={loadingAction === 'park'}
                                            />
                                            {parkForm.errors.path && (
                                                <p className="text-sm text-red-500">{parkForm.errors.path}</p>
                                            )}
                                        </div>
                                    </div>
                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setParkDialogOpen(false)}
                                            disabled={loadingAction === 'park'}
                                        >
                                            Cancel
                                        </Button>
                                        <Button type="submit" disabled={loadingAction === 'park'}>
                                            {loadingAction === 'park' ? (
                                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                            ) : (
                                                <Folder className="mr-2 h-4 w-4" />
                                            )}
                                            Park
                                        </Button>
                                    </DialogFooter>
                                </form>
                            </DialogContent>
                        </Dialog>

                        <Dialog open={linkDialogOpen} onOpenChange={setLinkDialogOpen}>
                            <DialogTrigger asChild>
                                <Button size="sm">
                                    <Link2 className="mr-2 h-4 w-4" />
                                    Link Site
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>Link Site</DialogTitle>
                                    <DialogDescription>
                                        Link a directory as a named Valet site.
                                    </DialogDescription>
                                </DialogHeader>
                                <form onSubmit={handleLink}>
                                    <div className="space-y-4 py-4">
                                        <div className="space-y-2">
                                            <Label htmlFor="link-name">Site Name</Label>
                                            <Input
                                                id="link-name"
                                                placeholder="myapp"
                                                value={linkForm.data.name}
                                                onChange={(e) => linkForm.setData('name', e.target.value)}
                                                disabled={loadingAction === 'link'}
                                            />
                                            {linkForm.errors.name && (
                                                <p className="text-sm text-red-500">{linkForm.errors.name}</p>
                                            )}
                                            <p className="text-xs text-muted-foreground">
                                                Lowercase letters, numbers, and hyphens only.
                                            </p>
                                        </div>
                                        <div className="space-y-2">
                                            <Label htmlFor="link-path">Directory Path</Label>
                                            <Input
                                                id="link-path"
                                                placeholder="/home/user/code/myapp"
                                                value={linkForm.data.path}
                                                onChange={(e) => linkForm.setData('path', e.target.value)}
                                                disabled={loadingAction === 'link'}
                                            />
                                            {linkForm.errors.path && (
                                                <p className="text-sm text-red-500">{linkForm.errors.path}</p>
                                            )}
                                        </div>
                                    </div>
                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setLinkDialogOpen(false)}
                                            disabled={loadingAction === 'link'}
                                        >
                                            Cancel
                                        </Button>
                                        <Button type="submit" disabled={loadingAction === 'link'}>
                                            {loadingAction === 'link' ? (
                                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                            ) : (
                                                <Link2 className="mr-2 h-4 w-4" />
                                            )}
                                            Link
                                        </Button>
                                    </DialogFooter>
                                </form>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>

                {/* Linked Sites */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Link2 className="h-5 w-5" />
                            Linked Sites ({sites.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {sites.length === 0 ? (
                            <Alert>
                                <AlertDescription>
                                    No linked sites found. Link a site to get started.
                                </AlertDescription>
                            </Alert>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Site Name</TableHead>
                                        <TableHead>Path</TableHead>
                                        <TableHead>SSL</TableHead>
                                        <TableHead className="text-right">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {sites.map((site) => (
                                        <TableRow key={site.name}>
                                            <TableCell className="font-medium">
                                                {site.name}.test
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {site.path}
                                            </TableCell>
                                            <TableCell>
                                                {site.secured ? (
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
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => handleUnlink(site.name)}
                                                    disabled={loadingAction === `unlink-${site.name}`}
                                                >
                                                    {loadingAction === `unlink-${site.name}` ? (
                                                        <Loader2 className="h-4 w-4 animate-spin" />
                                                    ) : (
                                                        <Unlink className="h-4 w-4" />
                                                    )}
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                {/* Parked Paths */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <FolderOpen className="h-5 w-5" />
                            Parked Paths ({paths.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {paths.length === 0 ? (
                            <Alert>
                                <AlertDescription>
                                    No parked paths found. Park a directory to auto-serve its subdirectories.
                                </AlertDescription>
                            </Alert>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Path</TableHead>
                                        <TableHead className="text-right">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {paths.map((item, index) => (
                                        <TableRow key={index}>
                                            <TableCell className="font-medium">
                                                {item.path}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => handleForget(item.path)}
                                                    disabled={loadingAction === `forget-${item.path}`}
                                                >
                                                    {loadingAction === `forget-${item.path}` ? (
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
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    )
}
