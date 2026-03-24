import { useState, useEffect, useRef } from 'react'
import { router } from '@inertiajs/react'
import { CheckCircle2, XCircle, Loader2, Terminal } from 'lucide-react'
import SetupLayout from '@/layouts/setup-layout'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'

export default function SetupStep1({ installed, version }) {
    const [installing, setInstalling] = useState(false)
    const [lines, setLines] = useState([])
    const [done, setDone] = useState(false)
    const logRef = useRef(null)

    useEffect(() => {
        if (logRef.current) {
            logRef.current.scrollTop = logRef.current.scrollHeight
        }
    }, [lines])

    const handleInstall = () => {
        setInstalling(true)
        setLines([])

        const source = new EventSource(route('setup.install.stream'))

        source.onmessage = (event) => {
            if (event.data === '__done__') {
                source.close()
                setInstalling(false)
                setDone(true)
                setTimeout(() => router.visit(route('setup.step2')), 1500)
                return
            }
            setLines((prev) => [...prev, event.data])
        }

        source.onerror = () => {
            source.close()
            setInstalling(false)
        }
    }

    return (
        <SetupLayout currentStep={1}>
            <div className='space-y-4'>
                <div>
                    <h2 className='text-lg font-semibold'>cloudflared Installation</h2>
                    <p className='text-sm text-muted-foreground mt-1'>
                        TunnelManager requires the cloudflared CLI to manage Cloudflare Tunnels.
                    </p>
                </div>

                {installed && !installing && !done ? (
                    <div className='space-y-4'>
                        <Alert>
                            <CheckCircle2 className='h-4 w-4 text-green-500' />
                            <AlertDescription className='flex items-center gap-2'>
                                cloudflared is installed
                                {version && (
                                    <Badge variant='secondary' className='font-mono text-xs'>
                                        {version}
                                    </Badge>
                                )}
                            </AlertDescription>
                        </Alert>
                        <Button className='w-full' onClick={() => router.visit(route('setup.step2'))}>
                            Next →
                        </Button>
                    </div>
                ) : done ? (
                    <div className='space-y-4'>
                        <Alert>
                            <CheckCircle2 className='h-4 w-4 text-green-500' />
                            <AlertDescription>Installation complete! Redirecting...</AlertDescription>
                        </Alert>
                    </div>
                ) : !installed && !installing ? (
                    <div className='space-y-4'>
                        <Alert variant='destructive'>
                            <XCircle className='h-4 w-4' />
                            <AlertDescription>
                                cloudflared was not found on your system.
                            </AlertDescription>
                        </Alert>
                        <Button className='w-full' onClick={handleInstall}>
                            Install cloudflared
                        </Button>
                    </div>
                ) : (
                    <div className='space-y-3'>
                        <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                            <Loader2 className='h-4 w-4 animate-spin' />
                            Installing cloudflared...
                        </div>
                        <div
                            ref={logRef}
                            className='h-48 overflow-y-auto rounded-md bg-zinc-950 p-3 font-mono text-xs text-zinc-300'
                        >
                            {lines.map((line, i) => (
                                <div key={i}>{line}</div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </SetupLayout>
    )
}
