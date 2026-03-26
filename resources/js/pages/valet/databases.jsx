import { useRef, useState } from 'react'
import { router, useForm } from '@inertiajs/react'
import { Database, Download, Loader2, Plus, RefreshCw, Trash2, Upload } from 'lucide-react'
import ValetLayout from '@/layouts/valet-layout'
import { Alert, AlertDescription } from '@/components/ui/alert'
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'

export default function ValetDatabases({ databases = [], configured = false }) {
    const [createDialogOpen, setCreateDialogOpen] = useState(false)
    const [importDialogOpen, setImportDialogOpen] = useState(false)
    const [dropConfirmOpen, setDropConfirmOpen] = useState(false)
    const [resetConfirmOpen, setResetConfirmOpen] = useState(false)
    const [selectedDatabase, setSelectedDatabase] = useState(null)
    const [loadingAction, setLoadingAction] = useState(null)
    const fileInputRef = useRef(null)

    const createForm = useForm({ name: '' })
    const importForm = useForm({ file: null, database: '' })

    const handleCreate = (e) => {
        e.preventDefault()
        setLoadingAction('create')
        createForm.post('/valet/database/create', {
            onSuccess: () => {
                setCreateDialogOpen(false)
                createForm.reset()
                setLoadingAction(null)
                router.reload()
            },
            onError: () => {
                setLoadingAction(null)
            },
        })
    }

    const handleDropClick = (name) => {
        setSelectedDatabase(name)
        setDropConfirmOpen(true)
    }

    const handleDropConfirm = () => {
        if (! selectedDatabase) {
            return
        }
        setLoadingAction(`drop-${selectedDatabase}`)
        setDropConfirmOpen(false)
        router.post(
            '/valet/database/drop',
            { name: selectedDatabase },
            {
                onSuccess: () => {
                    setLoadingAction(null)
                    setSelectedDatabase(null)
                    router.reload()
                },
                onError: () => {
                    setLoadingAction(null)
                },
            },
        )
    }

    const handleResetClick = (name) => {
        setSelectedDatabase(name)
        setResetConfirmOpen(true)
    }

    const handleResetConfirm = () => {
        if (! selectedDatabase) {
            return
        }
        setLoadingAction(`reset-${selectedDatabase}`)
        setResetConfirmOpen(false)
        router.post(
            '/valet/database/reset',
            { name: selectedDatabase },
            {
                onSuccess: () => {
                    setLoadingAction(null)
                    setSelectedDatabase(null)
                    router.reload()
                },
                onError: () => {
                    setLoadingAction(null)
                },
            },
        )
    }

    const handleImport = (e) => {
        e.preventDefault()
        if (! importForm.data.file) {
            return
        }
        setLoadingAction('import')
        importForm.post('/valet/database/import', {
            forceFormData: true,
            onSuccess: () => {
                setImportDialogOpen(false)
                importForm.reset()
                if (fileInputRef.current) {
                    fileInputRef.current.value = ''
                }
                setLoadingAction(null)
                router.reload()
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
                        <h1 className="text-2xl font-bold tracking-tight">Databases</h1>
                        <p className="text-muted-foreground">Manage Valet databases — create, export, import, and drop.</p>
                    </div>
                    {configured && (
                        <div className="flex items-center gap-2">
                            <Dialog open={importDialogOpen} onOpenChange={setImportDialogOpen}>
                                <DialogTrigger asChild>
                                    <Button variant="outline" size="sm">
                                        <Upload className="mr-2 h-4 w-4" />
                                        Import
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>Import Database</DialogTitle>
                                        <DialogDescription>
                                            Import an SQL file into a database.
                                        </DialogDescription>
                                    </DialogHeader>
                                    <form onSubmit={handleImport}>
                                        <div className="space-y-4 py-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="import-file">SQL File</Label>
                                                <Input
                                                    id="import-file"
                                                    type="file"
                                                    accept=".sql,.txt"
                                                    ref={fileInputRef}
                                                    onChange={(e) =>
                                                        importForm.setData('file', e.target.files?.[0] ?? null)
                                                    }
                                                    disabled={loadingAction === 'import'}
                                                />
                                                {importForm.errors.file && (
                                                    <p className="text-sm text-red-500">{importForm.errors.file}</p>
                                                )}
                                            </div>
                                            <div className="space-y-2">
                                                <Label htmlFor="import-database">
                                                    Target Database{' '}
                                                    <span className="text-muted-foreground">(optional)</span>
                                                </Label>
                                                <Input
                                                    id="import-database"
                                                    placeholder="Leave blank to use filename"
                                                    value={importForm.data.database}
                                                    onChange={(e) =>
                                                        importForm.setData('database', e.target.value)
                                                    }
                                                    disabled={loadingAction === 'import'}
                                                />
                                                {importForm.errors.database && (
                                                    <p className="text-sm text-red-500">
                                                        {importForm.errors.database}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                        <DialogFooter>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => setImportDialogOpen(false)}
                                                disabled={loadingAction === 'import'}
                                            >
                                                Cancel
                                            </Button>
                                            <Button type="submit" disabled={loadingAction === 'import'}>
                                                {loadingAction === 'import' ? (
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                ) : (
                                                    <Upload className="mr-2 h-4 w-4" />
                                                )}
                                                Import
                                            </Button>
                                        </DialogFooter>
                                    </form>
                                </DialogContent>
                            </Dialog>

                            <Dialog open={createDialogOpen} onOpenChange={setCreateDialogOpen}>
                                <DialogTrigger asChild>
                                    <Button size="sm">
                                        <Plus className="mr-2 h-4 w-4" />
                                        Create Database
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>Create Database</DialogTitle>
                                        <DialogDescription>
                                            Create a new database in Valet.
                                        </DialogDescription>
                                    </DialogHeader>
                                    <form onSubmit={handleCreate}>
                                        <div className="space-y-4 py-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="db-name">Database Name</Label>
                                                <Input
                                                    id="db-name"
                                                    placeholder="my_database"
                                                    value={createForm.data.name}
                                                    onChange={(e) =>
                                                        createForm.setData('name', e.target.value)
                                                    }
                                                    disabled={loadingAction === 'create'}
                                                />
                                                {createForm.errors.name && (
                                                    <p className="text-sm text-red-500">
                                                        {createForm.errors.name}
                                                    </p>
                                                )}
                                                <p className="text-xs text-muted-foreground">
                                                    Letters, numbers, underscores, and hyphens only.
                                                </p>
                                            </div>
                                        </div>
                                        <DialogFooter>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => setCreateDialogOpen(false)}
                                                disabled={loadingAction === 'create'}
                                            >
                                                Cancel
                                            </Button>
                                            <Button
                                                type="submit"
                                                disabled={loadingAction === 'create'}
                                            >
                                                {loadingAction === 'create' ? (
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                ) : (
                                                    <Plus className="mr-2 h-4 w-4" />
                                                )}
                                                Create
                                            </Button>
                                        </DialogFooter>
                                    </form>
                                </DialogContent>
                            </Dialog>
                        </div>
                    )}
                </div>

                {! configured ? (
                    <Alert>
                        <AlertDescription>
                            Database management is not configured. Run{' '}
                            <code className="rounded bg-muted px-1 font-mono text-sm">
                                valet db:configure
                            </code>{' '}
                            in your terminal to set up the database integration before using this
                            feature.
                        </AlertDescription>
                    </Alert>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Database className="h-5 w-5" />
                                Databases ({databases.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {databases.length === 0 ? (
                                <Alert>
                                    <AlertDescription>
                                        No databases found. Create one to get started.
                                    </AlertDescription>
                                </Alert>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Name</TableHead>
                                            <TableHead>Size</TableHead>
                                            <TableHead>Tables</TableHead>
                                            <TableHead className="text-right">Actions</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {databases.map((db) => (
                                            <TableRow key={db.name}>
                                                <TableCell className="font-medium">
                                                    {db.name}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground">
                                                    {db.size}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground">
                                                    {db.tables}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            asChild
                                                            title="Export database"
                                                        >
                                                            <a
                                                                href={`/valet/database/export/${encodeURIComponent(db.name)}`}
                                                                download
                                                            >
                                                                <Download className="h-4 w-4" />
                                                            </a>
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleResetClick(db.name)}
                                                            disabled={
                                                                loadingAction === `reset-${db.name}`
                                                            }
                                                            title="Reset database"
                                                        >
                                                            {loadingAction === `reset-${db.name}` ? (
                                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                            ) : (
                                                                <RefreshCw className="h-4 w-4" />
                                                            )}
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => handleDropClick(db.name)}
                                                            disabled={
                                                                loadingAction === `drop-${db.name}`
                                                            }
                                                            title="Drop database"
                                                        >
                                                            {loadingAction === `drop-${db.name}` ? (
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
                )}
            </div>

            {/* Drop confirmation dialog */}
            <AlertDialog open={dropConfirmOpen} onOpenChange={setDropConfirmOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Drop Database</AlertDialogTitle>
                        <AlertDialogDescription>
                            This will permanently drop the database{' '}
                            <strong>{selectedDatabase}</strong> and all of its data. This action
                            cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleDropConfirm}
                            className="bg-destructive text-white hover:bg-destructive/90"
                        >
                            Drop Database
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Reset confirmation dialog */}
            <AlertDialog open={resetConfirmOpen} onOpenChange={setResetConfirmOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Reset Database</AlertDialogTitle>
                        <AlertDialogDescription>
                            This will drop and recreate the database{' '}
                            <strong>{selectedDatabase}</strong>, removing all data. This action
                            cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleResetConfirm}
                            className="bg-destructive text-white hover:bg-destructive/90"
                        >
                            Reset Database
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </ValetLayout>
    )
}
