import { useState } from 'react'
import { router, Link } from '@inertiajs/react'
import { toast } from 'sonner'
import { ArrowLeft, CheckCircle2, Loader2 } from 'lucide-react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

function PhpIcon() {
    return (
        <svg width="28" height="28" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="32" cy="32" rx="30" ry="18" fill="#8892BE"/>
            <text x="32" y="38" textAnchor="middle" fill="white" fontSize="18" fontWeight="bold" fontFamily="monospace">php</text>
        </svg>
    )
}

function VersionCard({ version, isDefault, switching, onSetDefault }) {
    const isLoading = switching === version

    return (
        <div className={`rounded-xl border-2 bg-card p-5 flex flex-col gap-4 transition-all ${isDefault ? 'border-green-500 shadow-md' : 'border-border'}`}>
            <div className="flex items-center justify-between">
                <div className="flex items-center gap-3">
                    <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50">
                        <PhpIcon />
                    </div>
                    <div>
                        <p className="font-bold text-lg leading-tight">PHP {version}</p>
                        <p className="text-xs text-muted-foreground">php@{version}</p>
                    </div>
                </div>
                {isDefault ? (
                    <Badge className="bg-green-500 hover:bg-green-500 text-white gap-1">
                        <CheckCircle2 className="h-3 w-3" />
                        Default
                    </Badge>
                ) : (
                    <Badge variant="secondary">Installed</Badge>
                )}
            </div>

            {!isDefault && (
                <Button
                    variant="outline"
                    size="sm"
                    className="w-full"
                    disabled={switching !== null}
                    onClick={() => onSetDefault(version)}
                >
                    {isLoading ? (
                        <>
                            <Loader2 className="h-4 w-4 mr-2 animate-spin" />
                            Switching…
                        </>
                    ) : (
                        'Set as Default'
                    )}
                </Button>
            )}
        </div>
    )
}

export default function PhpPage({ installedVersions, cliVersion, webVersion: initialWebVersion }) {
    const [webVersion, setWebVersion] = useState(initialWebVersion)
    const [switching, setSwitching] = useState(null)

    function handleSetDefault(version) {
        setSwitching(version)

        router.post(
            route('settings.php-composer.switch'),
            { version },
            {
                onSuccess: () => {
                    setWebVersion(version)
                    toast.success(`Switched to PHP ${version}`)
                },
                onError: () => {
                    toast.error('Failed to switch PHP version.')
                },
                onFinish: () => {
                    setSwitching(null)
                },
            },
        )
    }

    return (
        <AppLayout>
            <div className="space-y-6 p-6">
                {/* Back link */}
                <Link
                    href="/apps"
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground transition-colors"
                >
                    <ArrowLeft className="h-4 w-4" />
                    Back to Apps
                </Link>

                {/* Header */}
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">PHP Version Manager</h1>
                    <p className="text-muted-foreground text-sm mt-1">
                        Manage installed PHP versions. One version is active as the Valet default.
                    </p>
                </div>

                {/* Info strip */}
                <div className="flex flex-wrap items-center gap-4 rounded-lg border bg-muted/40 px-4 py-3 text-sm">
                    <span className="text-muted-foreground">
                        CLI: <span className="font-medium text-foreground">{cliVersion}</span>
                    </span>
                    <span className="text-muted-foreground/40">|</span>
                    <span className="text-muted-foreground">
                        Web (FPM): <span className="font-medium text-foreground">{webVersion}</span>
                    </span>
                    <span className="text-muted-foreground/40">|</span>
                    <span className="text-muted-foreground">
                        {installedVersions.length} version{installedVersions.length !== 1 ? 's' : ''} installed
                    </span>
                </div>

                {/* Version cards */}
                {installedVersions.length === 0 ? (
                    <p className="text-sm text-muted-foreground py-10 text-center">
                        No PHP versions detected. Make sure Valet is installed.
                    </p>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {installedVersions.map((version) => (
                            <VersionCard
                                key={version}
                                version={version}
                                isDefault={version === webVersion}
                                switching={switching}
                                onSetDefault={handleSetDefault}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    )
}
