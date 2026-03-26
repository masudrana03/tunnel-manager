import { useState } from 'react'
import { router } from '@inertiajs/react'
import NodeLayout from '@/layouts/node-layout'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Plus, Trash2 } from 'lucide-react'

function PackageTable({ packages, manager, loadingAction, onUninstall }) {
    return (
        <div className="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Package</TableHead>
                        <TableHead>Version</TableHead>
                        <TableHead className="w-16 text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {packages.length === 0 ? (
                        <TableRow>
                            <TableCell colSpan={3} className="py-8 text-center text-muted-foreground">
                                No global packages found.
                            </TableCell>
                        </TableRow>
                    ) : (
                        packages.map((pkg) => (
                            <TableRow key={pkg.name}>
                                <TableCell className="font-mono font-medium">{pkg.name}</TableCell>
                                <TableCell>
                                    <Badge variant="secondary">{pkg.version || '—'}</Badge>
                                </TableCell>
                                <TableCell className="text-right">
                                    <AlertDialog>
                                        <AlertDialogTrigger asChild>
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                title="Uninstall"
                                                disabled={loadingAction === `${manager}-${pkg.name}`}
                                            >
                                                <Trash2 className="h-4 w-4 text-destructive" />
                                            </Button>
                                        </AlertDialogTrigger>
                                        <AlertDialogContent>
                                            <AlertDialogHeader>
                                                <AlertDialogTitle>Uninstall {pkg.name}</AlertDialogTitle>
                                                <AlertDialogDescription>
                                                    Remove <strong>{pkg.name}</strong> from global {manager} packages?
                                                </AlertDialogDescription>
                                            </AlertDialogHeader>
                                            <AlertDialogFooter>
                                                <AlertDialogCancel>Cancel</AlertDialogCancel>
                                                <AlertDialogAction
                                                    className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                    onClick={() => onUninstall(pkg.name, manager)}
                                                    disabled={loadingAction === `${manager}-${pkg.name}`}
                                                >
                                                    Uninstall
                                                </AlertDialogAction>
                                            </AlertDialogFooter>
                                        </AlertDialogContent>
                                    </AlertDialog>
                                </TableCell>
                            </TableRow>
                        ))
                    )}
                </TableBody>
            </Table>
        </div>
    )
}

export default function NodePackages({ npmPackages, yarnPackages, defaultManager }) {
    const [pkg, setPkg] = useState('')
    const [manager, setManager] = useState(defaultManager)
    const [installing, setInstalling] = useState(false)
    const [loadingAction, setLoadingAction] = useState(null)
    const [installError, setInstallError] = useState(null)

    const handleInstall = async (e) => {
        e.preventDefault()
        if (!pkg.trim()) {
            return
        }
        setInstalling(true)
        setInstallError(null)
        try {
            await axios.post(route('node.packages.store'), { package: pkg, manager })
            setPkg('')
            router.reload()
        } catch (err) {
            setInstallError(err.response?.data?.error ?? 'Installation failed.')
        } finally {
            setInstalling(false)
        }
    }

    const handleUninstall = async (name, mgr) => {
        setLoadingAction(`${mgr}-${name}`)
        try {
            await axios.delete(route('node.packages.destroy', { package: encodeURIComponent(name) }), {
                params: { manager: mgr },
            })
            router.reload()
        } catch {
            // silently reload
            router.reload()
        } finally {
            setLoadingAction(null)
        }
    }

    return (
        <NodeLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Global Packages</h1>
                    <p className="text-muted-foreground">Manage globally installed npm and yarn packages.</p>
                </div>

                <Card className="max-w-md">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Plus className="h-5 w-5" />
                            Install Package
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleInstall} className="space-y-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="pkg-name">Package name</Label>
                                <Input
                                    id="pkg-name"
                                    value={pkg}
                                    onChange={(e) => setPkg(e.target.value)}
                                    placeholder="e.g. typescript or @types/node"
                                    disabled={installing}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="pkg-manager">Package manager</Label>
                                <Select value={manager} onValueChange={setManager}>
                                    <SelectTrigger id="pkg-manager">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="npm">npm</SelectItem>
                                        <SelectItem value="yarn">yarn</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            {installError && (
                                <p className="text-sm text-destructive">{installError}</p>
                            )}
                            <Button type="submit" disabled={installing || !pkg.trim()}>
                                {installing ? 'Installing…' : 'Install'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Tabs defaultValue="npm">
                    <TabsList>
                        <TabsTrigger value="npm">npm</TabsTrigger>
                        <TabsTrigger value="yarn">yarn</TabsTrigger>
                    </TabsList>
                    <TabsContent value="npm" className="mt-4">
                        <PackageTable
                            packages={npmPackages}
                            manager="npm"
                            loadingAction={loadingAction}
                            onUninstall={handleUninstall}
                        />
                    </TabsContent>
                    <TabsContent value="yarn" className="mt-4">
                        <PackageTable
                            packages={yarnPackages}
                            manager="yarn"
                            loadingAction={loadingAction}
                            onUninstall={handleUninstall}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </NodeLayout>
    )
}
