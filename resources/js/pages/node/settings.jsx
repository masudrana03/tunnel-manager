import { router, useForm } from '@inertiajs/react'
import NodeLayout from '@/layouts/node-layout'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Settings2, Download } from 'lucide-react'

export default function NodeSettings({ defaultPackageManager, yarnInstalled }) {
    const { data, setData, post, processing, errors } = useForm({
        manager: defaultPackageManager,
    })

    const handleSave = (e) => {
        e.preventDefault()
        post(route('node.settings.update'))
    }

    const handleInstallYarn = () => {
        router.post(route('node.packages.store'), { package: 'yarn', manager: 'npm' })
    }

    return (
        <NodeLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Node Settings</h1>
                    <p className="text-muted-foreground">Configure default package manager preferences.</p>
                </div>

                <Card className="max-w-sm">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Settings2 className="h-5 w-5" />
                            Package Manager
                        </CardTitle>
                        <CardDescription>
                            Choose the default package manager for global installs.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSave} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="manager">Default manager</Label>
                                <Select
                                    value={data.manager}
                                    onValueChange={(val) => setData('manager', val)}
                                >
                                    <SelectTrigger id="manager">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="npm">npm</SelectItem>
                                        <SelectItem value="yarn" disabled={!yarnInstalled}>
                                            yarn {!yarnInstalled && '(not installed)'}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                {errors.manager && (
                                    <p className="text-sm text-destructive">{errors.manager}</p>
                                )}
                            </div>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving…' : 'Save'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {!yarnInstalled && (
                    <Card className="max-w-sm">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Download className="h-5 w-5" />
                                Install Yarn
                            </CardTitle>
                            <CardDescription>
                                Yarn is not installed. Install it globally via npm.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Button variant="outline" onClick={handleInstallYarn}>
                                <Download className="mr-2 h-4 w-4" />
                                Install Yarn
                            </Button>
                        </CardContent>
                    </Card>
                )}
            </div>
        </NodeLayout>
    )
}
