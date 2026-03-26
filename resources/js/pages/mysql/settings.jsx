import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import MysqlLayout from '@/layouts/mysql-layout'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import { Settings2, Plug } from 'lucide-react'

export default function MysqlSettings({ connection }) {
    const [testStatus, setTestStatus] = useState(null)
    const [testing, setTesting] = useState(false)

    const { data, setData, put, processing, errors } = useForm({
        host: connection?.host ?? '127.0.0.1',
        port: connection?.port ?? 3306,
        username: connection?.username ?? 'root',
        password: '',
    })

    const handleSave = (e) => {
        e.preventDefault()
        put(route('mysql.settings.update'))
    }

    const handleTest = async () => {
        setTesting(true)
        setTestStatus(null)
        try {
            const response = await axios.post(route('mysql.settings.test'), data)
            setTestStatus(response.data.success ? 'success' : 'failed')
        } catch {
            setTestStatus('failed')
        } finally {
            setTesting(false)
        }
    }

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Connection Settings</h1>
                    <p className="text-muted-foreground">Configure the MySQL connection credentials.</p>
                </div>

                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Settings2 className="h-5 w-5" />
                            MySQL Connection
                        </CardTitle>
                        <CardDescription>These credentials are used for all MySQL Manager operations.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSave} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="host">Host</Label>
                                <Input
                                    id="host"
                                    value={data.host}
                                    onChange={(e) => setData('host', e.target.value)}
                                    placeholder="127.0.0.1"
                                />
                                {errors.host && <p className="text-sm text-destructive">{errors.host}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="port">Port</Label>
                                <Input
                                    id="port"
                                    type="number"
                                    value={data.port}
                                    onChange={(e) => setData('port', parseInt(e.target.value, 10))}
                                    placeholder="3306"
                                />
                                {errors.port && <p className="text-sm text-destructive">{errors.port}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="username">Username</Label>
                                <Input
                                    id="username"
                                    value={data.username}
                                    onChange={(e) => setData('username', e.target.value)}
                                    placeholder="root"
                                />
                                {errors.username && <p className="text-sm text-destructive">{errors.username}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password">Password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="Leave blank to keep current"
                                    autoComplete="new-password"
                                />
                                {errors.password && <p className="text-sm text-destructive">{errors.password}</p>}
                            </div>

                            <div className="flex items-center gap-3 pt-2">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Saving…' : 'Save Settings'}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={testing}
                                    onClick={handleTest}
                                >
                                    <Plug className="mr-2 h-4 w-4" />
                                    {testing ? 'Testing…' : 'Test Connection'}
                                </Button>
                                {testStatus === 'success' && (
                                    <Badge variant="outline" className="border-green-500 text-green-600">Connected</Badge>
                                )}
                                {testStatus === 'failed' && (
                                    <Badge variant="outline" className="border-red-500 text-red-600">Failed</Badge>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </MysqlLayout>
    )
}
