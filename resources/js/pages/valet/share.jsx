import { useState, useEffect } from 'react'
import { Share2, Copy, Check, StopCircle, Loader2, AlertTriangle, Wifi, WifiOff } from 'lucide-react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'

export default function ValetShare({ isSharing: initialSharing, shareUrl: initialUrl, isNgrokInstalled }) {
    const [isSharing, setIsSharing] = useState(initialSharing)
    const [shareUrl, setShareUrl] = useState(initialUrl)
    const [site, setSite] = useState('')
    const [loading, setLoading] = useState(false)
    const [stopping, setStopping] = useState(false)
    const [copied, setCopied] = useState(false)
    const [error, setError] = useState(null)

    const getCsrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.content ?? ''

    // Poll status every 5s when sharing
    useEffect(() => {
        if (! isSharing) {
            return
        }

        const interval = setInterval(() => {
            fetch('/valet/share/status')
                .then((r) => r.json())
                .then((data) => {
                    setIsSharing(data.isSharing)
                    setShareUrl(data.url)
                })
                .catch(() => {
                    // Silently ignore poll errors
                })
        }, 5000)

        return () => clearInterval(interval)
    }, [isSharing])

    const handleShare = () => {
        if (! site.trim()) {
            return
        }

        setLoading(true)
        setError(null)

        fetch('/valet/share', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ site: site.trim() }),
        })
            .then((r) => r.json())
            .then((data) => {
                if (data.error) {
                    setError(data.error)
                } else {
                    setIsSharing(true)
                    setShareUrl(data.url ?? null)
                }
                setLoading(false)
            })
            .catch(() => {
                setError('Failed to start sharing. Please try again.')
                setLoading(false)
            })
    }

    const handleStop = () => {
        setStopping(true)
        setError(null)

        fetch('/valet/share/stop', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        })
            .then(() => {
                setIsSharing(false)
                setShareUrl(null)
                setStopping(false)
            })
            .catch(() => {
                setError('Failed to stop sharing. Please try again.')
                setStopping(false)
            })
    }

    const copyUrl = () => {
        if (shareUrl) {
            navigator.clipboard.writeText(shareUrl)
            setCopied(true)
            setTimeout(() => setCopied(false), 2000)
        }
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Ngrok Sharing</h1>
                        <p className="text-muted-foreground">
                            Share a local Valet site publicly via ngrok.
                        </p>
                    </div>
                    <Badge
                        variant={isSharing ? 'default' : 'outline'}
                        className="gap-1.5"
                    >
                        {isSharing ? (
                            <>
                                <Wifi className="h-3.5 w-3.5" />
                                Sharing Active
                            </>
                        ) : (
                            <>
                                <WifiOff className="h-3.5 w-3.5" />
                                Not Sharing
                            </>
                        )}
                    </Badge>
                </div>

                {! isNgrokInstalled && (
                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertDescription>
                            <strong>ngrok is not installed.</strong>{' '}
                            Download and install it from{' '}
                            <a
                                href="https://ngrok.com/download"
                                target="_blank"
                                rel="noreferrer"
                                className="underline underline-offset-2"
                            >
                                ngrok.com/download
                            </a>
                            , then make sure the <code className="text-xs">ngrok</code> binary is in your PATH.
                        </AlertDescription>
                    </Alert>
                )}

                {error && (
                    <Alert variant="destructive">
                        <AlertTriangle className="h-4 w-4" />
                        <AlertDescription>{error}</AlertDescription>
                    </Alert>
                )}

                {isSharing ? (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Share2 className="h-5 w-5" />
                                Active Share Session
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {shareUrl ? (
                                <div className="space-y-2">
                                    <Label>Public URL</Label>
                                    <div className="flex items-center gap-2">
                                        <div className="bg-muted flex-1 rounded-md border px-3 py-2 font-mono text-sm">
                                            {shareUrl}
                                        </div>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={copyUrl}
                                            className="shrink-0"
                                        >
                                            {copied ? (
                                                <>
                                                    <Check className="mr-1.5 h-4 w-4 text-green-500" />
                                                    Copied
                                                </>
                                            ) : (
                                                <>
                                                    <Copy className="mr-1.5 h-4 w-4" />
                                                    Copy
                                                </>
                                            )}
                                        </Button>
                                    </div>
                                    <p className="text-muted-foreground text-xs">
                                        URL refreshes every 5 seconds. The ngrok tunnel is live.
                                    </p>
                                </div>
                            ) : (
                                <Alert>
                                    <AlertDescription>
                                        Waiting for ngrok to establish the tunnel URL…
                                    </AlertDescription>
                                </Alert>
                            )}

                            <Button
                                variant="destructive"
                                onClick={handleStop}
                                disabled={stopping}
                            >
                                {stopping ? (
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                ) : (
                                    <StopCircle className="mr-2 h-4 w-4" />
                                )}
                                Stop Sharing
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Share2 className="h-5 w-5" />
                                Start Sharing
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <Label htmlFor="site-name">Site Name</Label>
                                <Input
                                    id="site-name"
                                    placeholder="my-app"
                                    value={site}
                                    onChange={(e) => setSite(e.target.value)}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            handleShare()
                                        }
                                    }}
                                    disabled={loading || ! isNgrokInstalled}
                                />
                                <p className="text-muted-foreground text-xs">
                                    Enter the Valet site name (without <code>.test</code>).
                                </p>
                            </div>

                            <Button
                                onClick={handleShare}
                                disabled={loading || ! site.trim() || ! isNgrokInstalled}
                            >
                                {loading ? (
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                ) : (
                                    <Share2 className="mr-2 h-4 w-4" />
                                )}
                                {loading ? 'Starting…' : 'Start Sharing'}
                            </Button>

                            {loading && (
                                <p className="text-muted-foreground text-sm">
                                    Starting ngrok tunnel, this may take a few seconds…
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </ValetLayout>
    )
}
