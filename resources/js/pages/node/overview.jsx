import NodeLayout from '@/layouts/node-layout'
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { AlertTriangle, CheckCircle2 } from 'lucide-react'
import { Link } from '@inertiajs/react'

export default function NodeOverview({
    installed,
    nvmInstalled,
    nvmVersion,
    nodeVersion,
    npmVersion,
    yarnInstalled,
    yarnVersion,
}) {
    return (
        <NodeLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Node Manager</h1>
                    <p className="text-muted-foreground">Manage Node.js versions and global packages.</p>
                </div>

                {!installed && (
                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertTitle>Node.js Not Installed</AlertTitle>
                        <AlertDescription>
                            Node.js is not installed or not found in PATH. Install Node.js via nvm to use this section.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Node.js Version</CardDescription>
                            <CardTitle className="text-lg font-mono">
                                {nodeVersion ?? '—'}
                            </CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>npm Version</CardDescription>
                            <CardTitle className="text-lg font-mono">
                                {npmVersion ?? '—'}
                            </CardTitle>
                        </CardHeader>
                    </Card>

                    <Card>
                        <CardHeader className="pb-2">
                            <CardDescription>Yarn Version</CardDescription>
                            <CardTitle className="text-lg font-mono">
                                {yarnInstalled ? (yarnVersion ?? '—') : (
                                    <span className="text-muted-foreground text-sm font-normal">Not installed</span>
                                )}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                <div className="flex flex-col gap-3">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            {nvmInstalled ? (
                                <CheckCircle2 className="h-5 w-5 text-green-500" />
                            ) : (
                                <AlertTriangle className="h-5 w-5 text-yellow-500" />
                            )}
                            <div>
                                <span className="font-medium">nvm</span>
                                {nvmInstalled ? (
                                    <Badge variant="outline" className="ml-2 border-green-500 text-green-600">
                                        {nvmVersion ?? 'Installed'}
                                    </Badge>
                                ) : (
                                    <Badge variant="outline" className="ml-2 border-yellow-500 text-yellow-600">
                                        Not installed
                                    </Badge>
                                )}
                            </div>
                        </div>
                        {!nvmInstalled && (
                            <Button asChild size="sm">
                                <Link href={route('node.install.index')}>Install NVM</Link>
                            </Button>
                        )}
                    </div>

                    <div className="flex items-center gap-3">
                        {yarnInstalled ? (
                            <CheckCircle2 className="h-5 w-5 text-green-500" />
                        ) : (
                            <AlertTriangle className="h-5 w-5 text-muted-foreground" />
                        )}
                        <div>
                            <span className="font-medium">Yarn</span>
                            {yarnInstalled ? (
                                <Badge variant="outline" className="ml-2 border-green-500 text-green-600">
                                    Installed
                                </Badge>
                            ) : (
                                <Badge variant="outline" className="ml-2">
                                    Not installed
                                </Badge>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </NodeLayout>
    )
}
