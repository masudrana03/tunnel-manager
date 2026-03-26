import { useState } from 'react'
import { router } from '@inertiajs/react'
import NodeLayout from '@/layouts/node-layout'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { CheckCircle2, Download, AlertTriangle, Terminal } from 'lucide-react'
import { toast } from 'sonner'

export default function NodeInstall({ nvmInstalled, nodeInstalled }) {
    const [installing, setInstalling] = useState(false)
    const [installOutput, setInstallOutput] = useState([])

    const handleInstall = async () => {
        setInstalling(true)
        setInstallOutput([])

        try {
            const response = await fetch(route('node.install.nvm'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
            })

            const data = await response.json()

            if (data.success) {
                toast.success(data.message)
                setInstallOutput(prev => [...prev, '✓ NVM installed successfully'])
                setTimeout(() => {
                    router.visit(route('node.index'))
                }, 2000)
            } else {
                toast.error(data.error || 'Installation failed')
                setInstallOutput(prev => [...prev, `✗ Error: ${data.error}`])
            }
        } catch (error) {
            toast.error('Installation failed')
            setInstallOutput(prev => [...prev, `✗ Network error: ${error.message}`])
        } finally {
            setInstalling(false)
        }
    }

    return (
        <NodeLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Install Node Version Manager</h1>
                    <p className="text-muted-foreground">Install NVM to manage multiple Node.js versions.</p>
                </div>

                {nvmInstalled ? (
                    <Alert>
                        <CheckCircle2 className="h-4 w-4" />
                        <AlertTitle>NVM Already Installed</AlertTitle>
                        <AlertDescription>
                            NVM is already installed on your system.{' '}
                            <button
                                type="button"
                                onClick={() => router.visit(route('node.index'))}
                                className="underline hover:text-primary"
                            >
                                Go to Node Manager
                            </button>
                        </AlertDescription>
                    </Alert>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Download className="h-5 w-5" />
                                Install NVM
                            </CardTitle>
                            <CardDescription>
                                This will install Node Version Manager (NVM) v0.40.0 using the official installation script.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <h4 className="font-medium">What will be installed:</h4>
                                <ul className="list-inside list-disc space-y-1 text-sm text-muted-foreground">
                                    <li>NVM (Node Version Manager) v0.40.0</li>
                                    <li>Configuration will be added to your shell profile (~/.bashrc, ~/.zshrc, etc.)</li>
                                    <li>You may need to restart your terminal or the application after installation</li>
                                </ul>
                            </div>

                            <Button
                                onClick={handleInstall}
                                disabled={installing}
                                className="w-full"
                            >
                                {installing ? (
                                    <>
                                        <Terminal className="mr-2 h-4 w-4 animate-spin" />
                                        Installing NVM...
                                    </>
                                ) : (
                                    <>
                                        <Download className="mr-2 h-4 w-4" />
                                        Install NVM
                                    </>
                                )}
                            </Button>

                            {installOutput.length > 0 && (
                                <div className="mt-4 rounded-lg border bg-muted p-4">
                                    <h5 className="mb-2 font-medium text-sm">Installation Output:</h5>
                                    <div className="space-y-1 font-mono text-xs">
                                        {installOutput.map((line, i) => (
                                            <div key={i}>{line}</div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <Alert>
                                <AlertTriangle className="h-4 w-4" />
                                <AlertTitle>Note</AlertTitle>
                                <AlertDescription>
                                    After installation, you'll need to restart the application or reload your shell
                                    environment for NVM to be available.
                                </AlertDescription>
                            </Alert>
                        </CardContent>
                    </Card>
                )}

                <div className="flex items-center gap-3">
                    <span className="font-medium">Installation Status:</span>
                    {nvmInstalled ? (
                        <Badge variant="outline" className="border-green-500 text-green-600">
                            <CheckCircle2 className="mr-1 h-3 w-3" />
                            NVM Installed
                        </Badge>
                    ) : (
                        <Badge variant="outline" className="border-yellow-500 text-yellow-600">
                            <AlertTriangle className="mr-1 h-3 w-3" />
                            NVM Not Installed
                        </Badge>
                    )}
                </div>

                <div className="flex items-center gap-3">
                    <span className="font-medium">Node.js Status:</span>
                    {nodeInstalled ? (
                        <Badge variant="outline" className="border-green-500 text-green-600">
                            <CheckCircle2 className="mr-1 h-3 w-3" />
                            Node Installed
                        </Badge>
                    ) : (
                        <Badge variant="outline" className="border-muted-foreground text-muted-foreground">
                            <AlertTriangle className="mr-1 h-3 w-3" />
                            Node Not Installed
                        </Badge>
                    )}
                </div>
            </div>
        </NodeLayout>
    )
}
