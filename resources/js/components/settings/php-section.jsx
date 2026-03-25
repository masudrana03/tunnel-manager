import { useState } from 'react'
import { toast } from 'sonner'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { Loader2 } from 'lucide-react'

export function PhpSection({ initialStatus, onStatusUpdate }) {
    const [status, setStatus] = useState(initialStatus)
    const [switching, setSwitching] = useState(false)

    const handleSwitch = async (version) => {
        if (version === status.web_version || switching) {
            return
        }

        setSwitching(true)
        try {
            const { data } = await axios.post(route('settings.php-composer.switch'), { version })
            if (data.success) {
                setStatus((prev) => ({ ...prev, web_version: data.web_version }))
                toast.success(data.message)
                onStatusUpdate?.()
            } else {
                toast.error(data.message || 'Failed to switch PHP version')
            }
        } catch {
            toast.error('Failed to switch PHP version')
        } finally {
            setSwitching(false)
        }
    }

    return (
        <div className="space-y-6">
            {/* Current Versions */}
            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium">CLI Version</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Badge variant="outline">PHP {status.cli_version}</Badge>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium">Web/FPM Version (Valet)</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Badge variant="outline">PHP {status.web_version}</Badge>
                    </CardContent>
                </Card>
            </div>

            {/* Installed Versions */}
            {status.installed_versions.length > 0 ? (
                <div>
                    <h4 className="text-sm font-medium mb-3">Installed Versions</h4>
                    <RadioGroup value={status.web_version}>
                        {status.installed_versions.map((v) => (
                            <div key={v} className="flex items-center gap-3 py-2">
                                <RadioGroupItem
                                    value={v}
                                    id={`php-${v}`}
                                    disabled={switching || v === status.web_version}
                                    onClick={() => handleSwitch(v)}
                                />
                                <Label htmlFor={`php-${v}`} className="flex items-center gap-2 cursor-pointer">
                                    <span>PHP {v}</span>
                                    {v === status.web_version && (
                                        <Badge variant="secondary" className="text-xs">Active</Badge>
                                    )}
                                    {switching && v !== status.web_version && (
                                        <Loader2 className="h-3 w-3 animate-spin" />
                                    )}
                                </Label>
                            </div>
                        ))}
                    </RadioGroup>
                </div>
            ) : (
                <div className="text-sm text-muted-foreground">
                    No PHP versions found. Make sure Valet is installed and configured.
                </div>
            )}
        </div>
    )
}
