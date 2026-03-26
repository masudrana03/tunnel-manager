import { useForm } from '@inertiajs/react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'

export default function ValetConfig({ config }) {
    const domainForm = useForm({ domain: config.domain })
    const portForm = useForm({ port: config.port })

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Valet Configuration</h1>
                    <p className="text-muted-foreground">Configure Valet domain and port settings.</p>
                </div>

                <Alert>
                    <AlertDescription>
                        Configuration changes require restarting Valet services to take effect.
                    </AlertDescription>
                </Alert>

                {/* Domain Card */}
                <Card>
                    <CardHeader>
                        <CardTitle>Domain TLD</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault()
                                domainForm.post(route('valet.config.domain'))
                            }}
                        >
                            <div className="space-y-4">
                                <div>
                                    <Label htmlFor="domain">Domain Extension</Label>
                                    <Input
                                        id="domain"
                                        value={domainForm.data.domain}
                                        onChange={(e) => domainForm.setData('domain', e.target.value)}
                                        placeholder="test"
                                    />
                                    {domainForm.errors.domain && (
                                        <p className="mt-1 text-sm text-red-500">{domainForm.errors.domain}</p>
                                    )}
                                </div>
                                <Button disabled={domainForm.processing}>Update Domain</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {/* Port Card */}
                <Card>
                    <CardHeader>
                        <CardTitle>Port Number</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault()
                                portForm.post(route('valet.config.port'))
                            }}
                        >
                            <div className="space-y-4">
                                <div>
                                    <Label htmlFor="port">Port</Label>
                                    <Input
                                        id="port"
                                        type="number"
                                        min="1"
                                        max="65535"
                                        value={portForm.data.port}
                                        onChange={(e) =>
                                            portForm.setData('port', parseInt(e.target.value) || 80)
                                        }
                                    />
                                    {portForm.errors.port && (
                                        <p className="mt-1 text-sm text-red-500">{portForm.errors.port}</p>
                                    )}
                                </div>
                                <Button disabled={portForm.processing}>Update Port</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
