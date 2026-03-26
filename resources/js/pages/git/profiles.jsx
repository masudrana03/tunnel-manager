import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import { toast } from 'sonner'
import { ArrowLeft, Plus, User, Mail, GitBranch, Key, Check, Trash2, Edit, Shield } from 'lucide-react'
import { router, Link } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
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
} from '@/components/ui/alert-dialog'

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? ''

export default function GitProfiles({ profiles = [], activeProfile = null }) {
    const [createDialogOpen, setCreateDialogOpen] = useState(false)
    const [editDialogOpen, setEditDialogOpen] = useState(false)
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false)
    const [selectedProfile, setSelectedProfile] = useState(null)
    const [loading, setLoading] = useState(null)

    const createForm = useForm({
        name: '',
        user_name: '',
        user_email: '',
        default_branch: 'main',
        ssh_key_path: '',
    })

    const editForm = useForm({
        name: '',
        user_name: '',
        user_email: '',
        default_branch: 'main',
        ssh_key_path: '',
    })

    const handleCreate = () => {
        createForm.post(route('git.profiles.store'), {
            onSuccess: () => {
                toast.success('Profile created successfully')
                setCreateDialogOpen(false)
                createForm.reset()
                router.reload()
            },
            onError: (errors) => {
                toast.error(Object.values(errors)[0] || 'Failed to create profile')
            },
            onFinish: () => setLoading(null),
        })
    }

    const handleEdit = () => {
        editForm.put(route('git.profiles.update', selectedProfile.id), {
            onSuccess: () => {
                toast.success('Profile updated successfully')
                setEditDialogOpen(false)
                setSelectedProfile(null)
                editForm.reset()
                router.reload()
            },
            onError: (errors) => {
                toast.error(Object.values(errors)[0] || 'Failed to update profile')
            },
            onFinish: () => setLoading(null),
        })
    }

    const handleDelete = () => {
        router.delete(route('git.profiles.destroy', selectedProfile.id), {
            onSuccess: () => {
                toast.success('Profile deleted successfully')
                setDeleteDialogOpen(false)
                setSelectedProfile(null)
                router.reload()
            },
            onError: (errors) => {
                toast.error(errors.profile || 'Failed to delete profile')
            },
            onFinish: () => setLoading(null),
        })
    }

    const handleActivate = (profile) => {
        setLoading(profile.id)
        fetch(route('git.profiles.activate', profile.id), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    toast.success(`Switched to ${profile.name} profile`)
                    router.reload()
                } else {
                    toast.error('Failed to activate profile')
                }
            })
            .catch(() => {
                toast.error('Failed to activate profile')
            })
            .finally(() => setLoading(null))
    }

    const openEditDialog = (profile) => {
        setSelectedProfile(profile)
        editForm.setData({
            name: profile.name,
            user_name: profile.user_name,
            user_email: profile.user_email,
            default_branch: profile.default_branch,
            ssh_key_path: profile.ssh_key_path || '',
        })
        setEditDialogOpen(true)
    }

    const openDeleteDialog = (profile) => {
        setSelectedProfile(profile)
        setDeleteDialogOpen(true)
    }

    return (
        <AppLayout>
            <div className="space-y-6">
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <Link href={route('git.index')}>
                            <Button variant="ghost" size="icon">
                                <ArrowLeft className="h-4 w-4" />
                            </Button>
                        </Link>
                        <div>
                            <h1 className="text-3xl font-bold tracking-tight">Git Profiles</h1>
                            <p className="text-muted-foreground">Manage multiple Git identities</p>
                        </div>
                    </div>
                    <Dialog open={createDialogOpen} onOpenChange={setCreateDialogOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus className="mr-2 h-4 w-4" />
                                New Profile
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Create Git Profile</DialogTitle>
                                <DialogDescription>
                                    Create a new Git profile with its own user identity
                                </DialogDescription>
                            </DialogHeader>
                            <div className="space-y-4">
                                <div>
                                    <Label htmlFor="name">Profile Name</Label>
                                    <Input
                                        id="name"
                                        placeholder="Work"
                                        value={createForm.data.name}
                                        onChange={(e) => createForm.setData('name', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="user_name">User Name</Label>
                                    <Input
                                        id="user_name"
                                        placeholder="John Doe"
                                        value={createForm.data.user_name}
                                        onChange={(e) => createForm.setData('user_name', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="user_email">User Email</Label>
                                    <Input
                                        id="user_email"
                                        type="email"
                                        placeholder="john@example.com"
                                        value={createForm.data.user_email}
                                        onChange={(e) => createForm.setData('user_email', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="default_branch">Default Branch</Label>
                                    <Input
                                        id="default_branch"
                                        placeholder="main"
                                        value={createForm.data.default_branch}
                                        onChange={(e) => createForm.setData('default_branch', e.target.value)}
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="ssh_key_path">SSH Key Path (Optional)</Label>
                                    <Input
                                        id="ssh_key_path"
                                        placeholder="~/.ssh/id_ed25519"
                                        value={createForm.data.ssh_key_path}
                                        onChange={(e) => createForm.setData('ssh_key_path', e.target.value)}
                                    />
                                </div>
                            </div>
                            <DialogFooter>
                                <Button
                                    variant="outline"
                                    onClick={() => setCreateDialogOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    onClick={handleCreate}
                                    disabled={createForm.processing || loading === 'create'}
                                >
                                    {createForm.processing || loading === 'create' ? (
                                        <>Creating...</>
                                    ) : (
                                        'Create Profile'
                                    )}
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>

                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {profiles.map((profile) => (
                        <Card key={profile.id} className={profile.is_default ? 'border-primary' : ''}>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-lg font-medium">{profile.name}</CardTitle>
                                {profile.is_default && (
                                    <Badge variant="default" className="ml-2">
                                        <Shield className="mr-1 h-3 w-3" />
                                        Active
                                    </Badge>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <div className="flex items-center text-sm text-muted-foreground">
                                    <User className="mr-2 h-4 w-4" />
                                    <span className="truncate">{profile.user_name}</span>
                                </div>
                                <div className="flex items-center text-sm text-muted-foreground">
                                    <Mail className="mr-2 h-4 w-4" />
                                    <span className="truncate">{profile.user_email}</span>
                                </div>
                                <div className="flex items-center text-sm text-muted-foreground">
                                    <GitBranch className="mr-2 h-4 w-4" />
                                    <span>{profile.default_branch}</span>
                                </div>
                                {profile.ssh_key_path && (
                                    <div className="flex items-center text-sm text-muted-foreground">
                                        <Key className="mr-2 h-4 w-4" />
                                        <span className="truncate">{profile.ssh_key_path}</span>
                                    </div>
                                )}
                                <div className="flex gap-2 pt-2">
                                    {!profile.is_default && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="flex-1"
                                            onClick={() => handleActivate(profile)}
                                            disabled={loading === profile.id}
                                        >
                                            {loading === profile.id ? (
                                                <>Switching...</>
                                            ) : (
                                                <>
                                                    <Check className="mr-1 h-3 w-3" />
                                                    Activate
                                                </>
                                            )}
                                        </Button>
                                    )}
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        onClick={() => openEditDialog(profile)}
                                    >
                                        <Edit className="h-4 w-4" />
                                    </Button>
                                    {!profile.is_default && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => openDeleteDialog(profile)}
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {profiles.length === 0 && (
                    <Card>
                        <CardContent className="flex flex-col items-center justify-center py-12">
                            <User className="h-12 w-12 text-muted-foreground mb-4" />
                            <h3 className="text-lg font-semibold mb-2">No profiles yet</h3>
                            <p className="text-muted-foreground mb-4">
                                Create your first Git profile to get started
                            </p>
                            <Button onClick={() => setCreateDialogOpen(true)}>
                                <Plus className="mr-2 h-4 w-4" />
                                Create Profile
                            </Button>
                        </CardContent>
                    </Card>
                )}
            </div>

            {/* Edit Dialog */}
            <Dialog open={editDialogOpen} onOpenChange={setEditDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Edit Git Profile</DialogTitle>
                        <DialogDescription>Update the Git profile settings</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div>
                            <Label htmlFor="edit-name">Profile Name</Label>
                            <Input
                                id="edit-name"
                                value={editForm.data.name}
                                onChange={(e) => editForm.setData('name', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label htmlFor="edit-user_name">User Name</Label>
                            <Input
                                id="edit-user_name"
                                value={editForm.data.user_name}
                                onChange={(e) => editForm.setData('user_name', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label htmlFor="edit-user_email">User Email</Label>
                            <Input
                                id="edit-user_email"
                                type="email"
                                value={editForm.data.user_email}
                                onChange={(e) => editForm.setData('user_email', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label htmlFor="edit-default_branch">Default Branch</Label>
                            <Input
                                id="edit-default_branch"
                                value={editForm.data.default_branch}
                                onChange={(e) => editForm.setData('default_branch', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label htmlFor="edit-ssh_key_path">SSH Key Path (Optional)</Label>
                            <Input
                                id="edit-ssh_key_path"
                                value={editForm.data.ssh_key_path}
                                onChange={(e) => editForm.setData('ssh_key_path', e.target.value)}
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setEditDialogOpen(false)}>
                            Cancel
                        </Button>
                        <Button
                            onClick={handleEdit}
                            disabled={editForm.processing || loading === 'edit'}
                        >
                            {editForm.processing || loading === 'edit' ? 'Updating...' : 'Update Profile'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Delete Confirmation Dialog */}
            <AlertDialog open={deleteDialogOpen} onOpenChange={setDeleteDialogOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Delete Profile?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Are you sure you want to delete &quot;{selectedProfile?.name}&quot;? This
                            action cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={handleDelete}
                            disabled={loading === 'delete'}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            {loading === 'delete' ? 'Deleting...' : 'Delete'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    )
}
