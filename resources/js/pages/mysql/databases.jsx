import { useState } from 'react'
import { router, useForm } from '@inertiajs/react'
import MysqlLayout from '@/layouts/mysql-layout'
import { Button } from '@/components/ui/button'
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
import { Plus, Table2, Download, Trash2 } from 'lucide-react'

export default function MysqlDatabases({ databases }) {
    const [createOpen, setCreateOpen] = useState(false)
    const [loadingAction, setLoadingAction] = useState(null)

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        charset: 'utf8mb4',
        collation: 'utf8mb4_unicode_ci',
    })

    const handleCreate = (e) => {
        e.preventDefault()
        post(route('mysql.databases.store'), {
            onSuccess: () => {
                setCreateOpen(false)
                reset()
                router.reload()
            },
        })
    }

    const handleDrop = (name) => {
        setLoadingAction(`drop-${name}`)
        axios.delete(route('mysql.databases.destroy', { name }))
            .then(() => router.reload())
            .finally(() => setLoadingAction(null))
    }

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Databases</h1>
                        <p className="text-muted-foreground">Manage your MySQL databases.</p>
                    </div>

                    <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus className="mr-2 h-4 w-4" />
                                New Database
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Create Database</DialogTitle>
                                <DialogDescription>Create a new MySQL database.</DialogDescription>
                            </DialogHeader>
                            <form onSubmit={handleCreate} className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="db-name">Name</Label>
                                    <Input
                                        id="db-name"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="my_database"
                                    />
                                    {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="charset">Character Set</Label>
                                    <Input
                                        id="charset"
                                        value={data.charset}
                                        onChange={(e) => setData('charset', e.target.value)}
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="collation">Collation</Label>
                                    <Input
                                        id="collation"
                                        value={data.collation}
                                        onChange={(e) => setData('collation', e.target.value)}
                                    />
                                </div>
                                <DialogFooter>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Creating…' : 'Create'}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Charset</TableHead>
                                <TableHead>Collation</TableHead>
                                <TableHead className="w-36 text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {databases.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={4} className="text-center text-muted-foreground py-8">
                                        No databases found.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                databases.map((db) => (
                                    <TableRow key={db.name}>
                                        <TableCell className="font-mono font-medium">{db.name}</TableCell>
                                        <TableCell>{db.charset}</TableCell>
                                        <TableCell className="text-muted-foreground">{db.collation}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex items-center justify-end gap-1">
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    title="Browse tables"
                                                    onClick={() => router.visit(`/mysql/databases/${db.name}/tables`)}
                                                >
                                                    <Table2 className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    title="Export"
                                                    asChild
                                                >
                                                    <a href={route('mysql.export', { name: db.name })}>
                                                        <Download className="h-4 w-4" />
                                                    </a>
                                                </Button>
                                                <AlertDialog>
                                                    <AlertDialogTrigger asChild>
                                                        <Button size="icon" variant="ghost" title="Drop database">
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </AlertDialogTrigger>
                                                    <AlertDialogContent>
                                                        <AlertDialogHeader>
                                                            <AlertDialogTitle>Drop Database</AlertDialogTitle>
                                                            <AlertDialogDescription>
                                                                Are you sure you want to drop <strong>{db.name}</strong>? This action cannot be undone.
                                                            </AlertDialogDescription>
                                                        </AlertDialogHeader>
                                                        <AlertDialogFooter>
                                                            <AlertDialogCancel>Cancel</AlertDialogCancel>
                                                            <AlertDialogAction
                                                                className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                                onClick={() => handleDrop(db.name)}
                                                                disabled={loadingAction === `drop-${db.name}`}
                                                            >
                                                                {loadingAction === `drop-${db.name}` ? 'Dropping…' : 'Drop'}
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
        </MysqlLayout>
    )
}
