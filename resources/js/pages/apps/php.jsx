import { useState } from 'react'
import { router, Link } from '@inertiajs/react'
import { toast } from 'sonner'
import { ArrowLeft, CheckCircle2, Loader2, Download } from 'lucide-react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

function PhpIcon({ dimmed = false }) {
    return (
        <svg width="28" height="28" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="32" cy="32" rx="30" ry="18" fill={dimmed ? '#c4c8d8' : '#8892BE'}/>
            <text x="32" y="38" textAnchor="middle" fill="white" fontSize="18" fontWeight="bold" fontFamily="monospace">php</text>
        </svg>
    )
}

function VersionCard({ item, switching, onSetDefault, onInstall }) {
    const { version, installed, isDefault } = item
    const isLoading = switching === version

    let cardClass = 'rounded-xl border-2 p-5 flex flex-col gap-4 transition-all'
    if (isDefault) {
        cardClass += ' border-green-500 bg-card shadow-md'
    } else if (installed) {
        cardClass += ' border-border bg-card'
    } else {
        cardClass += ' border-border bg-muted/30'
    }

    return (
        <div className={cardClass}>
            <div className="flex items-center justify-between">
                <div className="flex items-center gap-3">
                    <div className={`h-11 w-11 rounded-xl flex items-center justify-center ${installed ? 'bg-indigo-50' : 'bg-muted'}`}>
                        <PhpIcon dimmed={!installed} />
                    </div>
                    <div>
                        <p className={`font-bold text-lg leading-tight ${!installed ? 'text-muted-foreground' : ''}`}>
                            PHP {version}
                        </p>
                        <p className="text-xs text-muted-foreground">php@{version}</p>
                    </div>
                </div>

                {isDefault && (
                    <Badge className="bg-green-500 hover:bg-green-500 text-white gap-1 shrink-0">
                        <CheckCircle2 className="h-3 w-3" />
                        Default
                    </Badge>
                )}
                {installed && !isDefault && (
                    <Badge variant="secondary" className="shrink-0">Installed</Badge>
                )}
                {!installed && (
                    <Badge variant="outline" className="text-muted-foreground shrink-0">Available</Badge>
                )}
            </div>

            {isDefault ? null : installed ? (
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
            ) : (
                <Button
                    variant="outline"
                    size="sm"
                    className="w-full text-muted-foreground"
                    onClick={() => onInstall(version)}
                >
                    <Download className="h-4 w-4 mr-2" />
                    Install
                </Button>
            )}
        </div>
    )
}

export default function PhpPage({ versions, cliVersion: initialCliVersion, webVersion }) {
    const [cliVersion, setCliVersion] = useState(initialCliVersion)
    const [switching, setSwitching] = useState(null)

    const installedCount = versions.filter((v) => v.installed).length

    const versionList = versions.map((v) => ({
        ...v,
        isDefault: v.version === cliVersion,
    }))

    function handleSetDefault(version) {
        setSwitching(version)

        router.post(
            route('settings.php-composer.switch'),
            { version },
            {
                onSuccess: () => {
                    setCliVersion(version)
                    toast.success(`Switched to PHP ${version}`)
                },
                onError: (errors) => {
                    toast.error(errors.switch ?? 'Failed to switch PHP version.')
                },
                onFinish: () => {
                    setSwitching(null)
                },
            },
        )
    }

    function handleInstall(version) {
        toast.info(`PHP ${version} install coming soon.`)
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

                <div>
                    <h1 className="text-2xl font-bold tracking-tight">PHP Version Manager</h1>
                    <p className="text-muted-foreground text-sm mt-1">
                        Manage installed PHP versions. One version is active as the system CLI default.
                    </p>
                </div>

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
                        <span className="font-medium text-foreground">{installedCount}</span> of {versions.length} installed
                    </span>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    {versionList.map((item) => (
                        <VersionCard
                            key={item.version}
                            item={item}
                            switching={switching}
                            onSetDefault={handleSetDefault}
                            onInstall={handleInstall}
                        />
                    ))}
                </div>
            </div>
        </AppLayout>
    )
}
