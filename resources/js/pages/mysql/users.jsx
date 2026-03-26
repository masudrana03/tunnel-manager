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
import { Plus, Trash2, Key } from 'lucide-react'

export default function MysqlUsers({ users, databases }) {
    const [createOpen, setCreateOpen] = useState(false)
    const [grantsOpen, setGrantsOpen] = useState(false)
    const [selectedUser, setSelectedUser] = useState(null)
    const [grants, setGrants] = useState([])
    const [loadingGrants, setLoadingGrants] = useState(false)

    const { data, setData, post, processing, errors, reset } = useForm({
        username: '',
        host: '%',
        password: '',
    })

    const handleCreate = (e) => {
        e.preventDefault()
        post(route('mysql.users.store'), {
            onSuccess: () => {
                setCreateOpen(false)
                reset()
                router.reload()
            },
        })
    }

    const handleDrop = (username, host) => {
        axios.delete(route('mysql.users.destroy', { username, host }))
            .then(() => router.reload())
    }

    const handleViewGrants = (user) => {
        setSelectedUser(user)
        setGrantsOpen(true)
        setLoadingGrants(true)
        axios.get(route('mysql.users.grants', { username: user.user, host: user.host }))
            .then((res) => setGrants(res.data.grants ?? []))
            .catch(() => setGrants([]))
            .finally(() => setLoadingGrants(false))
    }

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Users</h1>
                        <p className="text-muted-foreground">Manage MySQL users and privileges.</p>
                    </div>

                    <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus className="mr-2 h-4 w-4" />
                                New User
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Create User</DialogTitle>
                                <DialogDescription>Create a new MySQL user account.</DialogDescription>
                            </DialogHeader>
                            <form onSubmit={handleCreate} className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="u-username">Username</Label>
                                    <Input
                                        id="u-username"
                                        value={data.username}
                                        onChange={(e) => setData('username', e.target.value)}
                                        placeholder="newuser"
                                    />
                                    {errors.username && <p className="text-sm text-destructive">{errors.username}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="u-host">Host</Label>
                                    <Input
                                        id="u-host"
                                        value={data.host}
                                        onChange={(e) => setData('host', e.target.value)}
                                        placeholder="%"
                                    />
                                    {errors.host && <p className="text-sm text-destructive">{errors.host}</p>}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="u-password">Password</Label>
                                    <Input
                                        id="u-password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                    />
                                    {errors.password && <p className="text-sm text-destructive">{errors.password}</p>}
                                </div>
                                <DialogFooter>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Creating…' : 'Create User'}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                {/* Grants dialog */}
                <Dialog open={grantsOpen} onOpenChange={setGrantsOpen}>
                    <DialogContent className="max-w-2xl">
                        <DialogHeader>
                            <DialogTitle>
                                Grants for {selectedUser?.user}@{selectedUser?.host}
                            </DialogTitle>
                        </DialogHeader>
                        <div className="max-h-80 overflow-y-auto rounded border bg-muted p-3 font-mono text-sm">
                            {loadingGrants ? (
                                <p className="text-muted-foreground">Loading…</p>
                            ) : grants.length === 0 ? (
                                <p className="text-muted-foreground">No grants found.</p>
                            ) : (
                                grants.map((g, i) => <div key={i}>{g}</div>)
                            )}
                        </div>
                    </DialogContent>
                </Dialog>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>User</TableHead>
                                <TableHead>Host</TableHead>
                                <TableHead className="w-28 text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={3} className="text-center text-muted-foreground py-8">
                                        No users found.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                users.map((user) => (
                                    <TableRow key={`${user.user}@${user.host}`}>
                                        <TableCell className="font-mono font-medium">{user.user}</TableCell>
                                        <TableCell className="font-mono">{user.host}</TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex items-center justify-end gap-1">
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    title="View grants"
                                                    onClick={() => handleViewGrants(user)}
                                                >
                                                    <Key className="h-4 w-4" />
                                                </Button>
                                                <AlertDialog>
                                                    <AlertDialogTrigger asChild>
                                                        <Button size="icon" variant="ghost">
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </AlertDialogTrigger>
                                                    <AlertDialogContent>
                                                        <AlertDialogHeader>
                                                            <AlertDialogTitle>Drop User</AlertDialogTitle>
                                                            <AlertDialogDescription>
                                                                Drop <strong>{user.user}@{user.host}</strong>? This cannot be undone.
                                                            </AlertDialogDescription>
                                                        </AlertDialogHeader>
                                                        <AlertDialogFooter>
                                                            <AlertDialogCancel>Cancel</AlertDialogCancel>
                                                            <AlertDialogAction
                                                                className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                                onClick={() => handleDrop(user.user, user.host)}
                                                            >
                                                                Drop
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
