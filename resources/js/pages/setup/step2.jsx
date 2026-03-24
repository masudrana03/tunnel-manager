import { useState, useEffect, useRef } from 'react'
import { router } from '@inertiajs/react'
import { CheckCircle2, Loader2 } from 'lucide-react'
import SetupLayout from '@/layouts/setup-layout'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'

export default function SetupStep2({ logged_in: initialLoggedIn }) {
    const [loggedIn, setLoggedIn] = useState(initialLoggedIn)
    const [waiting, setWaiting] = useState(false)
    const pollRef = useRef(null)

    useEffect(() => {
        return () => {
            if (pollRef.current) {
                clearInterval(pollRef.current)
            }
        }
    }, [])

    const handleLogin = async () => {
        setWaiting(true)
        await axios.post(route('setup.login'))

        pollRef.current = setInterval(async () => {
            try {
                const { data } = await axios.get(route('setup.login.check'))
                if (data.logged_in) {
                    clearInterval(pollRef.current)
                    setLoggedIn(true)
                    setWaiting(false)
                    setTimeout(() => router.visit(route('setup.step3')), 1000)
                }
            } catch {
                // ignore transient errors
            }
        }, 2000)
    }

    return (
        <SetupLayout currentStep={2}>
            <div className='space-y-4'>
                <div>
                    <h2 className='text-lg font-semibold'>Cloudflare Login</h2>
                    <p className='text-sm text-muted-foreground mt-1'>
                        Authenticate with your Cloudflare account to manage tunnels.
                    </p>
                </div>

                {loggedIn ? (
                    <div className='space-y-4'>
                        <Alert>
                            <CheckCircle2 className='h-4 w-4 text-green-500' />
                            <AlertDescription>
                                {waiting ? 'Login successful! Redirecting...' : 'Already logged in to Cloudflare.'}
                            </AlertDescription>
                        </Alert>
                        {!waiting && (
                            <Button className='w-full' onClick={() => router.visit(route('setup.step3'))}>
                                Next →
                            </Button>
                        )}
                    </div>
                ) : waiting ? (
                    <div className='space-y-3'>
                        <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                            <Loader2 className='h-4 w-4 animate-spin' />
                            Waiting for browser authorization...
                        </div>
                        <p className='text-xs text-muted-foreground'>
                            Complete the authorization in your browser, then return here.
                        </p>
                    </div>
                ) : (
                    <div className='space-y-4'>
                        <p className='text-sm text-muted-foreground'>
                            Click below to open a browser window and authorize TunnelManager
                            with your Cloudflare account.
                        </p>
                        <Button className='w-full' onClick={handleLogin}>
                            Login to Cloudflare
                        </Button>
                    </div>
                )}
            </div>
        </SetupLayout>
    )
}
