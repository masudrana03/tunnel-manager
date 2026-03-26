import { useState, useEffect } from 'react'
import { useForm } from '@inertiajs/react'
import {
    Folder,
    FolderOpen,
    Link2,
    Unlink,
    Lock,
    Unlock,
    Trash2,
    Loader2,
    ChevronRight,
    Copy,
    Check,
    ExternalLink,
    MoreHorizontal,
} from 'lucide-react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'

export default function ValetSites({ linkedSites, parkedPaths, tld = 'test' }) {
    // Ensure we have arrays even if props are undefined
    const sites = Array.isArray(linkedSites) ? linkedSites : []
    const paths = Array.isArray(parkedPaths) ? parkedPaths : []
    const [linkDialogOpen, setLinkDialogOpen] = useState(false)
    const [parkDialogOpen, setParkDialogOpen] = useState(false)
    const [loadingAction, setLoadingAction] = useState(null)
    const [selectedPath, setSelectedPath] = useState(paths[0]?.path ?? null)
    const [pathSites, setPathSites] = useState(null)
    const [pathSitesLoading, setPathSitesLoading] = useState(false)

    const [copiedUrl, setCopiedUrl] = useState(null)
    const [availableEditors, setAvailableEditors] = useState(null)

    const selectedPathMeta = paths.find((p) => p.path === selectedPath) ?? null

    const siteUrl = (site) =>
        `${site.secured ? 'https' : 'http'}://${site.name}.${tld}`

    const handleCopyUrl = (site) => {
        window.axios.post('/valet/sites/copy-url', { url: siteUrl(site) })
        setCopiedUrl(site.name)
        setTimeout(() => setCopiedUrl(null), 1500)
    }

    const handleOpenFolder = (path) => {
        window.axios.post('/valet/sites/open-folder', { path })
    }

    const handleOpenBrowser = (site) => {
        window.axios.post('/valet/sites/open-browser', { url: siteUrl(site) })
    }

    const handleOpenEditor = (path, editor) => {
        window.axios.post('/valet/editor/open', { path, editor })
    }

    useEffect(() => {
        if (! selectedPath) {
            setPathSites(null)
            return
        }
        setPathSitesLoading(true)
        fetch(`/valet/sites/path-sites?path=${encodeURIComponent(selectedPath)}`)
            .then((r) => r.json())
            .then((data) => setPathSites(data))
            .finally(() => setPathSitesLoading(false))
    }, [selectedPath])

    // Fetch available editors
    useEffect(() => {
        window.axios
            .get('/valet/editor')
            .then((r) => r.data)
            .then((data) => {
                if (data.editors) {
                    setAvailableEditors(data.editors)
                }
            })
    }, [])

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

    const handleSecure = (site) => {
        setLoadingAction(`secure-${site}`)
        linkForm.post('/valet/sites/secure', {
            data: { site },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleUnsecure = (site) => {
        if (! confirm(`Are you sure you want to remove SSL from "${site}"?`)) {
            return
        }
        setLoadingAction(`unsecure-${site}`)
        linkForm.post('/valet/sites/unsecure', {
            data: { site },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleIsolate = (site, phpVersion) => {
        if (phpVersion === 'global') {
            handleUnisolate(site)
            return
        }
        setLoadingAction(`isolate-${site}`)
        linkForm.post('/valet/sites/isolate', {
            data: { site, phpVersion },
            onSuccess: () => {
                setLoadingAction(null)
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleUnisolate = (site) => {
        setLoadingAction(`unisolate-${site}`)
        linkForm.post('/valet/sites/unisolate', {
            data: { site },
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
                                        <TableHead>PHP Version</TableHead>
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
                                            <TableCell>
                                                <Select
                                                    value={site.phpVersion || 'global'}
                                                    onValueChange={(value) => handleIsolate(site.name, value)}
                                                    disabled={loadingAction?.startsWith('isolate') || loadingAction?.startsWith('unisolate')}
                                                >
                                                    <SelectTrigger className="h-8 w-[140px]">
                                                        <SelectValue placeholder="Global" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="global">Global</SelectItem>
                                                        <SelectItem value="8.4">PHP 8.4</SelectItem>
                                                        <SelectItem value="8.3">PHP 8.3</SelectItem>
                                                        <SelectItem value="8.2">PHP 8.2</SelectItem>
                                                        <SelectItem value="8.1">PHP 8.1</SelectItem>
                                                        <SelectItem value="8.0">PHP 8.0</SelectItem>
                                                        <SelectItem value="7.4">PHP 7.4</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-1">
                                                    {/* Editor Dropdown */}
                                                    {availableEditors && (
                                                        <DropdownMenu>
                                                            <DropdownMenuTrigger asChild>
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    title="Open in Editor"
                                                                >
                                                                    <FolderOpen className="h-4 w-4" />
                                                                </Button>
                                                            </DropdownMenuTrigger>
                                                            <DropdownMenuContent>
                                                                {Object.entries(availableEditors)
                                                                    .filter(([_, ed]) => ed.installed)
                                                                    .map(([key, ed]) => (
                                                                        <DropdownMenuItem
                                                                            key={key}
                                                                            onClick={() =>
                                                                                handleOpenEditor(
                                                                                    site.path,
                                                                                    key
                                                                                )
                                                                            }
                                                                        >
                                                                            {ed.name}
                                                                        </DropdownMenuItem>
                                                                    ))}
                                                            </DropdownMenuContent>
                                                        </DropdownMenu>
                                                    )}
                                                    {site.secured ? (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleUnsecure(site.name)}
                                                            disabled={loadingAction === `unsecure-${site.name}`}
                                                            title="Remove SSL"
                                                        >
                                                            {loadingAction === `unsecure-${site.name}` ? (
                                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                            ) : (
                                                                <Unlock className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                    ) : (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleSecure(site.name)}
                                                            disabled={loadingAction === `secure-${site.name}`}
                                                            title="Add SSL"
                                                        >
                                                            {loadingAction === `secure-${site.name}` ? (
                                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                            ) : (
                                                                <Lock className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                    )}
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => handleUnlink(site.name)}
                                                        disabled={loadingAction === `unlink-${site.name}`}
                                                        title="Unlink site"
                                                    >
                                                        {loadingAction === `unlink-${site.name}` ? (
                                                            <Loader2 className="h-4 w-4 animate-spin" />
                                                        ) : (
                                                            <Unlink className="h-4 w-4" />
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

                {/* Parked Paths — master/detail */}
                <div className="flex gap-4 items-start">
                    {/* Left: path list */}
                    <Card className="w-1/3 shrink-0">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <FolderOpen className="h-5 w-5" />
                                Parked Paths ({paths.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-0">
                            {paths.length === 0 ? (
                                <div className="px-6 pb-6">
                                    <Alert>
                                        <AlertDescription>
                                            No parked paths found. Park a directory to auto-serve its subdirectories.
                                        </AlertDescription>
                                    </Alert>
                                </div>
                            ) : (
                                <ul className="divide-y">
                                    {paths.map((item) => {
                                        const isSelected = item.path === selectedPath
                                        const baseName = item.path.split('/').filter(Boolean).pop() ?? item.path
                                        return (
                                            <li
                                                key={item.path}
                                                className={`flex items-center gap-3 px-4 py-3 cursor-pointer transition-colors hover:bg-muted/50 ${isSelected ? 'bg-muted' : ''}`}
                                                onClick={() => setSelectedPath(item.path)}
                                            >
                                                <Folder className="h-4 w-4 text-muted-foreground shrink-0" />
                                                <div className="min-w-0 flex-1">
                                                    <p className="truncate font-medium text-sm">{baseName}</p>
                                                    <p className="truncate text-xs text-muted-foreground">{item.path}</p>
                                                </div>
                                                <Badge variant="secondary" className="shrink-0">
                                                    {item.totalSites}
                                                </Badge>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="h-7 w-7 shrink-0"
                                                    onClick={(e) => {
                                                        e.stopPropagation()
                                                        handleForget(item.path)
                                                    }}
                                                    disabled={loadingAction === `forget-${item.path}`}
                                                >
                                                    {loadingAction === `forget-${item.path}` ? (
                                                        <Loader2 className="h-3 w-3 animate-spin" />
                                                    ) : (
                                                        <Trash2 className="h-3 w-3" />
                                                    )}
                                                </Button>
                                                {isSelected && <ChevronRight className="h-4 w-4 text-muted-foreground shrink-0" />}
                                            </li>
                                        )
                                    })}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    {/* Right: selected path detail */}
                    <Card className="flex-1">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-3">
                                <FolderOpen className="h-5 w-5" />
                                {selectedPathMeta ? (
                                    <>
                                        <span className="truncate">
                                            {selectedPathMeta.path.split('/').filter(Boolean).pop() ?? selectedPathMeta.path}
                                        </span>
                                        <div className="ml-auto flex items-center gap-2">
                                            <Badge variant="secondary">
                                                {selectedPathMeta.totalSites} projects
                                            </Badge>
                                            {selectedPathMeta.securedSites > 0 && (
                                                <Badge variant="outline" className="gap-1">
                                                    <Lock className="h-3 w-3" />
                                                    {selectedPathMeta.securedSites} SSL
                                                </Badge>
                                            )}
                                        </div>
                                    </>
                                ) : (
                                    <span className="text-muted-foreground font-normal text-sm">
                                        Select a path to view its projects
                                    </span>
                                )}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {! selectedPathMeta ? (
                                <Alert>
                                    <AlertDescription>
                                        Select a parked path on the left to see its projects.
                                    </AlertDescription>
                                </Alert>
                            ) : pathSitesLoading ? (
                                <div className="flex items-center justify-center py-8 text-muted-foreground gap-2">
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                    <span className="text-sm">Loading projects…</span>
                                </div>
                            ) : ! pathSites || pathSites.sites.length === 0 ? (
                                <Alert>
                                    <AlertDescription>
                                        No subdirectories found in this path.
                                    </AlertDescription>
                                </Alert>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Project</TableHead>
                                            <TableHead>SSL</TableHead>
                                            <TableHead className="text-right">Actions</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {pathSites.sites.map((site) => (
                                            <TableRow key={site.path}>
                                                <TableCell className="font-medium">
                                                    {site.name}.{tld}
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
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-7 w-7"
                                                            title="Copy URL"
                                                            onClick={() => handleCopyUrl(site)}
                                                        >
                                                            {copiedUrl === site.name ? (
                                                                <Check className="h-3.5 w-3.5 text-green-500" />
                                                            ) : (
                                                                <Copy className="h-3.5 w-3.5" />
                                                            )}
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-7 w-7"
                                                            title="Open folder"
                                                            onClick={() => handleOpenFolder(site.path)}
                                                        >
                                                            <FolderOpen className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="h-7 w-7"
                                                            title="Open in browser"
                                                            onClick={() => handleOpenBrowser(site)}
                                                        >
                                                            <ExternalLink className="h-3.5 w-3.5" />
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
            </div>
        </ValetLayout>
    )
}
