import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import { toast } from 'sonner'
import { ArrowLeft, GitBranch, Key, Plus, Copy, Check, Loader2, TestTube, FolderOpen, Download, AlertTriangle } from 'lucide-react'
import { router, Link } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Alert, AlertDescription } from '@/components/ui/alert'

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? ''

export default function GitIndex({
    installed,
    version,
    userName,
    userEmail,
    defaultBranch,
    sshKeys = [],
}) {
    const [copiedKey, setCopiedKey] = useState(null)
    const [testingSsh, setTestingSsh] = useState(false)
    const [sshTestResult, setSshTestResult] = useState(null)
    const [generatingKey, setGeneratingKey] = useState(false)
    const [keyDialogOpen, setKeyDialogOpen] = useState(false)
    const [installing, setInstalling] = useState(false)

    const handleInstallGit = async () => {
        setInstalling(true)
        try {
            const response = await fetch(route('git.install'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            })

            const data = await response.json()

            if (data.success) {
                toast.success(data.message)
                setTimeout(() => router.reload(), 2000)
            } else {
                toast.error(data.error || 'Failed to install Git')
            }
        } catch {
            toast.error('Failed to install Git')
        } finally {
            setInstalling(false)
        }
    }

    const configForm = useForm({
        userName: userName || '',
        userEmail: userEmail || '',
        defaultBranch: defaultBranch || 'main',
    })

    const keyForm = useForm({
        email: '',
        passphrase: '',
        type: 'ed25519',
        comment: 'tunnel-manager',
    })

    const sshTestForm = useForm({
        host: 'github.com',
        port: 22,
        keyPath: '',
    })

    const handleSaveConfig = (e) => {
        e.preventDefault()
        configForm.post('/git/config', {
            onSuccess: () => toast.success('Git configuration saved'),
            onError: () => toast.error('Failed to save Git configuration'),
        })
    }

    const handleGenerateKey = async (e) => {
        e.preventDefault()
        setGeneratingKey(true)
        setSshTestResult(null)

        try {
            const response = await fetch('/git/ssh-key/generate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(keyForm.data),
            })

            const data = await response.json()

            if (response.ok) {
                toast.success('SSH key generated successfully')
                setKeyDialogOpen(false)
                keyForm.reset()
                router.reload()
            } else {
                toast.error(data.message || 'Failed to generate SSH key')
            }
        } catch {
            toast.error('Failed to generate SSH key')
        } finally {
            setGeneratingKey(false)
        }
    }

    const handleCopyPublicKey = async (keyPath) => {
        try {
            const response = await fetch(`/git/ssh-key/public?path=${encodeURIComponent(keyPath)}`)
            const data = await response.json()

            if (data.publicKey) {
                await navigator.clipboard.writeText(data.publicKey)
                setCopiedKey(keyPath)
                toast.success('Public key copied to clipboard')
                setTimeout(() => setCopiedKey(null), 2000)
            }
        } catch {
            toast.error('Failed to copy public key')
        }
    }

    const handleTestSsh = async (e) => {
        e.preventDefault()
        setTestingSsh(true)
        setSshTestResult(null)

        try {
            const response = await fetch('/git/ssh/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(sshTestForm.data),
            })

            const data = await response.json()
            setSshTestResult(data)

            if (data.success) {
                toast.success('SSH connection successful')
            } else {
                toast.error('SSH connection failed')
            }
        } catch {
            toast.error('Failed to test SSH connection')
            setSshTestResult({ success: false, error: 'Connection failed' })
        } finally {
            setTestingSsh(false)
        }
    }

    if (!installed) {
        return (
            <AppLayout>
                <div className="space-y-6 p-6">
                    <Link
                        href="/apps"
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground transition-colors"
                    >
                        <ArrowLeft className="h-4 w-4" />
                        Back to Apps
                    </Link>

                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Git Manager</h1>
                        <p className="text-muted-foreground text-sm mt-1">
                            Manage Git profiles, SSH keys, and repository discovery.
                        </p>
                    </div>

                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertDescription className="flex items-center justify-between gap-4">
                            <span>
                                Git is not installed on this system. Install Git to manage Git profiles,
                                SSH keys, and repository discovery.
                            </span>
                            <Button
                                size="sm"
                                onClick={handleInstallGit}
                                disabled={installing}
                            >
                                {installing ? (
                                    <>
                                        <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                        Installing…
                                    </>
                                ) : (
                                    <>
                                        <Download className="mr-2 h-4 w-4" />
                                        Install Git
                                    </>
                                )}
                            </Button>
                        </AlertDescription>
                    </Alert>
                </div>
            </AppLayout>
        )
    }

    return (
        <AppLayout>
            <div className="space-y-6 p-6">
                <Link
                    href="/apps"
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground transition-colors"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Back to Apps
                </Link>

                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Git Manager</h1>
                        <p className="text-muted-foreground text-sm mt-1">
                            Manage Git profiles, SSH keys, and repository discovery.
                        </p>
                    </div>
                    <Badge variant="outline" className="gap-1">
                        <GitBranch className="h-3.5 w-3.5" />
                        v{version}
                    </Badge>
                </div>

                <Tabs defaultValue="config">
                    <TabsList>
                        <TabsTrigger value="config">Configuration</TabsTrigger>
                        <TabsTrigger value="ssh">SSH Keys</TabsTrigger>
                        <TabsTrigger value="profiles">Profiles</TabsTrigger>
                        <TabsTrigger value="repos">Repositories</TabsTrigger>
                    </TabsList>

                    <TabsContent value="config">
                        <div className="grid gap-6">
                            {/* Global Config */}
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-sm font-medium">Global Configuration</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <form onSubmit={handleSaveConfig} className="space-y-4">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="userName">User Name</Label>
                                                <Input
                                                    id="userName"
                                                    value={configForm.data.userName}
                                                    onChange={(e) => configForm.setData('userName', e.target.value)}
                                                    placeholder="John Doe"
                                                />
                                                {configForm.errors.userName && (
                                                    <p className="text-sm text-red-500">{configForm.errors.userName}</p>
                                                )}
                                            </div>

                                            <div className="space-y-2">
                                                <Label htmlFor="userEmail">User Email</Label>
                                                <Input
                                                    id="userEmail"
                                                    type="email"
                                                    value={configForm.data.userEmail}
                                                    onChange={(e) => configForm.setData('userEmail', e.target.value)}
                                                    placeholder="john@example.com"
                                                />
                                                {configForm.errors.userEmail && (
                                                    <p className="text-sm text-red-500">{configForm.errors.userEmail}</p>
                                                )}
                                            </div>

                                            <div className="space-y-2">
                                                <Label htmlFor="defaultBranch">Default Branch</Label>
                                                <Input
                                                    id="defaultBranch"
                                                    value={configForm.data.defaultBranch}
                                                    onChange={(e) => configForm.setData('defaultBranch', e.target.value)}
                                                    placeholder="main"
                                                />
                                                {configForm.errors.defaultBranch && (
                                                    <p className="text-sm text-red-500">{configForm.errors.defaultBranch}</p>
                                                )}
                                            </div>
                                        </div>

                                        <Button type="submit" disabled={configForm.processing}>
                                            {configForm.processing ? (
                                                <>
                                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                    Saving…
                                                </>
                                            ) : (
                                                'Save Configuration'
                                            )}
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>

                            {/* Info Cards */}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <Card>
                                    <CardHeader className="pb-2">
                                        <CardTitle className="text-sm font-medium">Binary Path</CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <code className="text-xs bg-muted px-2 py-1 rounded">
                                            {version ? '/usr/bin/git' : 'Not found'}
                                        </code>
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader className="pb-2">
                                        <CardTitle className="text-sm font-medium">Config File</CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <code className="text-xs bg-muted px-2 py-1 rounded">
                                            ~/.gitconfig
                                        </code>
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader className="pb-2">
                                        <CardTitle className="text-sm font-medium">SSH Directory</CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <code className="text-xs bg-muted px-2 py-1 rounded">
                                            ~/.ssh/
                                        </code>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>
                    </TabsContent>

                    <TabsContent value="ssh">
                        <div className="space-y-6">
                            {/* SSH Key Actions */}
                            <div className="flex justify-between items-center">
                                <div>
                                    <h3 className="text-lg font-semibold">SSH Keys</h3>
                                    <p className="text-sm text-muted-foreground">
                                        Manage your SSH keys for Git authentication.
                                    </p>
                                </div>
                                <Dialog open={keyDialogOpen} onOpenChange={setKeyDialogOpen}>
                                    <DialogTrigger asChild>
                                        <Button>
                                            <Plus className="mr-2 h-4 w-4" />
                                            Generate Key
                                        </Button>
                                    </DialogTrigger>
                                    <DialogContent>
                                        <DialogHeader>
                                            <DialogTitle>Generate SSH Key</DialogTitle>
                                            <DialogDescription>
                                                Create a new SSH key pair for Git authentication.
                                            </DialogDescription>
                                        </DialogHeader>
                                        <form onSubmit={handleGenerateKey} className="space-y-4">
                                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div className="space-y-2">
                                                    <Label htmlFor="key-email">Email</Label>
                                                    <Input
                                                        id="key-email"
                                                        type="email"
                                                        value={keyForm.data.email}
                                                        onChange={(e) => keyForm.setData('email', e.target.value)}
                                                        placeholder="user@example.com"
                                                        required
                                                    />
                                                </div>

                                                <div className="space-y-2">
                                                    <Label htmlFor="key-type">Key Type</Label>
                                                    <Select
                                                        value={keyForm.data.type}
                                                        onValueChange={(value) => keyForm.setData('type', value)}
                                                    >
                                                        <SelectTrigger id="key-type">
                                                            <SelectValue />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <SelectItem value="ed25519">ED25519 (Recommended)</SelectItem>
                                                            <SelectItem value="rsa">RSA</SelectItem>
                                                            <SelectItem value="ecdsa">ECDSA</SelectItem>
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                <div className="space-y-2">
                                                    <Label htmlFor="key-passphrase">Passphrase (Optional)</Label>
                                                    <Input
                                                        id="key-passphrase"
                                                        type="password"
                                                        value={keyForm.data.passphrase}
                                                        onChange={(e) => keyForm.setData('passphrase', e.target.value)}
                                                        placeholder="Leave empty for no passphrase"
                                                    />
                                                </div>

                                                <div className="space-y-2">
                                                    <Label htmlFor="key-comment">Comment</Label>
                                                    <Input
                                                        id="key-comment"
                                                        value={keyForm.data.comment}
                                                        onChange={(e) => keyForm.setData('comment', e.target.value)}
                                                        placeholder="tunnel-manager"
                                                    />
                                                </div>
                                            </div>

                                            <DialogFooter>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => setKeyDialogOpen(false)}
                                                    disabled={generatingKey}
                                                >
                                                    Cancel
                                                </Button>
                                                <Button type="submit" disabled={generatingKey}>
                                                    {generatingKey ? (
                                                        <>
                                                            <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                            Generating…
                                                        </>
                                                    ) : (
                                                        'Generate Key'
                                                    )}
                                                </Button>
                                            </DialogFooter>
                                        </form>
                                    </DialogContent>
                                </Dialog>
                            </div>

                            {/* SSH Keys List */}
                            {sshKeys.length === 0 ? (
                                <Alert>
                                    <AlertDescription>
                                        No SSH keys found. Generate a new key to get started with Git authentication.
                                    </AlertDescription>
                                </Alert>
                            ) : (
                                <div className="grid gap-4">
                                    {sshKeys.map((key) => (
                                        <Card key={key.path}>
                                            <CardContent className="pt-6">
                                                <div className="flex items-center justify-between">
                                                    <div className="flex items-center gap-3">
                                                        <div className="h-10 w-10 rounded-lg bg-red-50 flex items-center justify-center">
                                                            <Key className="h-5 w-5 text-red-500" />
                                                        </div>
                                                        <div>
                                                            <p className="font-medium">{key.name}</p>
                                                            <p className="text-xs text-muted-foreground">{key.type} • {key.path}</p>
                                                        </div>
                                                    </div>

                                                    <div className="flex gap-2">
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => handleCopyPublicKey(key.path)}
                                                        >
                                                            {copiedKey === key.path ? (
                                                                <>
                                                                    <Check className="mr-2 h-4 w-4" />
                                                                    Copied
                                                                </>
                                                            ) : (
                                                                <>
                                                                    <Copy className="mr-2 h-4 w-4" />
                                                                    Copy Public Key
                                                                </>
                                                            )}
                                                        </Button>

                                                        {key.hasPubKey && (
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => {
                                                                    sshTestForm.setData('keyPath', key.path)
                                                                    document.getElementById('ssh-test')?.click()
                                                                }}
                                                            >
                                                                <TestTube className="mr-2 h-4 w-4" />
                                                                Test
                                                            </Button>
                                                        )}

                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() => window.open(`file://${key.path}`)}
                                                        >
                                                            <FolderOpen className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </div>
                                            </CardContent>
                                        </Card>
                                    ))}
                                </div>
                            )}

                            {/* SSH Test */}
                            {sshTestForm.data.keyPath && (
                                <Card className="border-yellow-200 bg-yellow-50 dark:border-yellow-900 dark:bg-yellow-950">
                                    <CardContent className="pt-6">
                                        <form onSubmit={handleTestSsh} className="space-y-4">
                                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <div className="space-y-2">
                                                    <Label htmlFor="ssh-host">Host</Label>
                                                    <Input
                                                        id="ssh-host"
                                                        value={sshTestForm.data.host}
                                                        onChange={(e) => sshTestForm.setData('host', e.target.value)}
                                                        placeholder="github.com"
                                                    />
                                                </div>

                                                <div className="space-y-2">
                                                    <Label htmlFor="ssh-port">Port</Label>
                                                    <Input
                                                        id="ssh-port"
                                                        type="number"
                                                        value={sshTestForm.data.port}
                                                        onChange={(e) => sshTestForm.setData('port', parseInt(e.target.value) || 22)}
                                                    />
                                                </div>

                                                <div className="flex items-end">
                                                    <Button
                                                        type="submit"
                                                        variant={sshTestResult?.success ? 'default' : 'outline'}
                                                        className="w-full"
                                                        disabled={testingSsh}
                                                    >
                                                        {testingSsh ? (
                                                            <>
                                                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                                                Testing…
                                                            </>
                                                        ) : (
                                                            <>
                                                                <TestTube className="mr-2 h-4 w-4" />
                                                                Test Connection
                                                            </>
                                                        )}
                                                    </Button>
                                                </div>
                                            </div>

                                            {sshTestResult && (
                                                <Alert variant={sshTestResult.success ? 'default' : 'destructive'}>
                                                    <AlertDescription>
                                                        {sshTestResult.success
                                                            ? `Connection successful! ${sshTestResult.output || ''}`
                                                            : `Connection failed: ${sshTestResult.error || sshTestResult.output || ''}`}
                                                    </AlertDescription>
                                                </Alert>
                                            )}
                                        </form>
                                    </CardContent>
                                </Card>
                            )}
                        </div>
                    </TabsContent>

                    <TabsContent value="profiles">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm font-medium">Git Profiles</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="text-center py-8">
                                    <p className="text-sm text-muted-foreground mb-4">
                                        Manage multiple Git identities for different projects
                                    </p>
                                    <Link href={route('git.profiles.index')}>
                                        <Button>
                                            <Plus className="mr-2 h-4 w-4" />
                                            Manage Profiles
                                        </Button>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    </TabsContent>

                    <TabsContent value="repos">
                        <div className="flex flex-col items-center justify-center py-12 text-center">
                            <FolderOpen className="h-12 w-12 text-muted-foreground mb-4" />
                            <h3 className="text-lg font-semibold">Repository Scanner</h3>
                            <p className="text-sm text-muted-foreground max-w-md mt-2">
                                Scan configured directories for Git repositories. This feature is coming soon.
                            </p>
                        </div>
                    </TabsContent>
                </Tabs>
            </div>
        </AppLayout>
    )
}
