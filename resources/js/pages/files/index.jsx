import { useState, useEffect } from 'react'
import { router } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import {
    FolderOpen,
    File,
    ArrowLeft,
    ArrowRight,
    Home,
    Grid3x3,
    List,
    Search,
    FolderPlus,
    RefreshCw,
    Layers,
} from 'lucide-react'
import { toast } from 'sonner'
import OrganizeDialog from '@/components/files/organize-dialog'
import axios from 'axios'

export default function FileManager({ initialPath }) {
    const [currentPath, setCurrentPath] = useState(initialPath)
    const [items, setItems] = useState([])
    const [stats, setStats] = useState(null)
    const [loading, setLoading] = useState(false)
    const [viewMode, setViewMode] = useState('grid') // 'grid' or 'list'
    const [searchQuery, setSearchQuery] = useState('')
    const [selectedItems, setSelectedItems] = useState([])
    const [showOrganizeDialog, setShowOrganizeDialog] = useState(false)
    const [error, setError] = useState(null)

    const loadDirectory = async (path) => {
        setLoading(true)
        setError(null)

        try {
            const response = await axios.get(route('files.browse'), {
                params: { path },
            })

            if (response.data.error) {
                setError(response.data.error)
                setItems([])
                setStats(null)
            } else {
                setItems(response.data.items)
                setStats(response.data.stats)
                setCurrentPath(response.data.path)
            }
        } catch (err) {
            setError(err.message)
            setItems([])
        } finally {
            setLoading(false)
        }
    }

    useEffect(() => {
        loadDirectory(currentPath)
    }, [])

    const handleNavigate = (path) => {
        loadDirectory(path)
        setSelectedItems([])
    }

    const handleGoUp = () => {
        const parentPath = currentPath.split('/').slice(0, -1).join('/') || '/'
        handleNavigate(parentPath)
    }

    const handleGoHome = () => {
        handleNavigate(initialPath)
    }

    const handleItemClick = (item) => {
        if (item.type === 'directory') {
            handleNavigate(item.path)
        }
    }

    const handleItemSelect = (itemPath) => {
        setSelectedItems((prev) =>
            prev.includes(itemPath)
                ? prev.filter((p) => p !== itemPath)
                : [...prev, itemPath],
        )
    }

    const filteredItems = items.filter((item) =>
        item.name.toLowerCase().includes(searchQuery.toLowerCase()),
    )

    const formatSize = (bytes) => {
        if (bytes === 0) return '0 B'
        const k = 1024
        const sizes = ['B', 'KB', 'MB', 'GB']
        const i = Math.floor(Math.log(bytes) / Math.log(k))

        return `${parseFloat((bytes / Math.pow(k, i)).toFixed(1))} ${sizes[i]}`
    }

    const getFileIcon = (item) => {
        if (item.type === 'directory') {
            return <FolderOpen className="h-6 w-6 text-blue-500" />
        }

        return <File className="h-6 w-6 text-gray-400" />
    }

    return (
        <AppLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            File Manager
                        </h1>
                        <p className="text-muted-foreground">
                            Browse and organize your files
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => setShowOrganizeDialog(true)}
                    >
                        <Layers className="mr-2 h-4 w-4" />
                        Organize
                    </Button>
                </div>

                {error && (
                    <Alert variant="destructive">
                        <AlertTitle>Error</AlertTitle>
                        <AlertDescription>{error}</AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2 flex-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={handleGoHome}
                                    title="Go to home"
                                >
                                    <Home className="h-4 w-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={handleGoUp}
                                    disabled={currentPath === '/'}
                                    title="Go up"
                                >
                                    <ArrowLeft className="h-4 w-4" />
                                </Button>
                                <div className="flex-1">
                                    <Input
                                        value={currentPath}
                                        readOnly
                                        className="font-mono text-sm"
                                    />
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => loadDirectory(currentPath)}
                                    disabled={loading}
                                    title="Refresh"
                                >
                                    <RefreshCw
                                        className={`h-4 w-4 ${loading ? 'animate-spin' : ''}`}
                                    />
                                </Button>
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={() =>
                                        setViewMode(viewMode === 'grid' ? 'list' : 'grid')
                                    }
                                    title={
                                        viewMode === 'grid'
                                            ? 'Switch to list view'
                                            : 'Switch to grid view'
                                    }
                                >
                                    {viewMode === 'grid' ? (
                                        <List className="h-4 w-4" />
                                    ) : (
                                        <Grid3x3 className="h-4 w-4" />
                                    )}
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 flex items-center gap-2">
                            <div className="relative flex-1">
                                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    placeholder="Search files..."
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    className="pl-9"
                                />
                            </div>
                        </div>

                        {stats && (
                            <div className="mb-4 flex items-center gap-4 text-sm text-muted-foreground">
                                <span>{stats.total_files} files</span>
                                <span>{formatSize(stats.total_size)}</span>
                            </div>
                        )}

                        {loading ? (
                            <div className="flex justify-center py-12">
                                <RefreshCw className="h-8 w-8 animate-spin text-muted-foreground" />
                            </div>
                        ) : filteredItems.length === 0 ? (
                            <div className="flex flex-col items-center justify-center py-12 text-center">
                                <FolderOpen className="mb-4 h-12 w-12 text-muted-foreground" />
                                <p className="text-muted-foreground">
                                    {searchQuery
                                        ? 'No files match your search'
                                        : 'This folder is empty'}
                                </p>
                            </div>
                        ) : (
                            <div
                                className={
                                    viewMode === 'grid'
                                        ? 'grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6'
                                        : 'flex flex-col gap-2'
                                }
                            >
                                {filteredItems.map((item) => (
                                    <div
                                        key={item.path}
                                        className={`group relative cursor-pointer rounded-lg border p-4 transition-colors hover:bg-accent ${
                                            selectedItems.includes(item.path)
                                                ? 'border-primary bg-accent'
                                                : 'border-border'
                                        }`}
                                        onClick={() => handleItemClick(item)}
                                        onContextMenu={(e) => {
                                            e.preventDefault()
                                            handleItemSelect(item.path)
                                        }}
                                    >
                                        <div className="flex items-center gap-3">
                                            {getFileIcon(item)}
                                            <div
                                                className={
                                                    viewMode === 'grid'
                                                        ? 'truncate'
                                                        : 'flex-1'
                                                }
                                            >
                                                <div className="truncate text-sm font-medium">
                                                    {item.name}
                                                </div>
                                                <div
                                                    className={`text-xs text-muted-foreground ${
                                                        viewMode === 'grid'
                                                            ? 'truncate'
                                                            : ''
                                                    }`}
                                                >
                                                    {item.type === 'directory'
                                                        ? 'Folder'
                                                        : formatSize(item.size)}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <OrganizeDialog
                open={showOrganizeDialog}
                onOpenChange={setShowOrganizeDialog}
                currentPath={currentPath}
                onSuccess={() => loadDirectory(currentPath)}
            />
        </AppLayout>
    )
}
