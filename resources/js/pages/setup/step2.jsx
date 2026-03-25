import { useState, useEffect, useRef } from 'react'
import { router } from '@inertiajs/react'
import { CheckCircle2, XCircle, Loader2, ExternalLink } from 'lucide-react'
import SetupLayout from '@/layouts/setup-layout'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'

export default function SetupStep2({ logged_in: initialLoggedIn }) {
    const [loggedIn, setLoggedIn] = useState(initialLoggedIn)
    const [waiting, setWaiting] = useState(false)
    const [authUrl, setAuthUrl] = useState(null)
    const [loginError, setLoginError] = useState(null)
    const urlPollRef = useRef(null)
    const loginPollRef = useRef(null)

    useEffect(() => {
        return () => {
            clearInterval(urlPollRef.current)
            clearInterval(loginPollRef.current)
        }
    }, [])

    const handleLogin = async () => {
        setWaiting(true)
        setAuthUrl(null)
        setLoginError(null)

        // Start the cloudflared login process
        await axios.post(route('setup.login'))

        // Poll for the auth URL (cloudflared takes ~1-2s to print it)
        urlPollRef.current = setInterval(async () => {
            try {
                const { data } = await axios.get(route('setup.login.url'))
                if (data.error) {
                    clearInterval(urlPollRef.current)
                    setLoginError(data.error)
                    setWaiting(false)
                    return
                }
                if (data.url) {
                    clearInterval(urlPollRef.current)
                    setAuthUrl(data.url)
                    // Auto-open in system browser
                    window.open(data.url, '_blank')
                    // Now start polling for cert.pem
                    startLoginPoll()
                }
            } catch {
                // ignore transient errors
            }
        }, 1000)
    }

    const startLoginPoll = () => {
        loginPollRef.current = setInterval(async () => {
            try {
                const { data } = await axios.get(route('setup.login.check'))
                if (data.logged_in) {
                    clearInterval(loginPollRef.current)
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

                {loginError ? (
                    <div className='space-y-4'>
                        <Alert variant='destructive'>
                            <XCircle className='h-4 w-4' />
                            <AlertDescription>{loginError}</AlertDescription>
                        </Alert>
                        <Button className='w-full' variant='outline' onClick={handleLogin}>
                            Retry
                        </Button>
                    </div>
                ) : loggedIn ? (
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
                    <div className='space-y-4'>
                        {authUrl ? (
                            <div className='space-y-3'>
                                <Alert>
                                    <CheckCircle2 className='h-4 w-4 text-blue-500' />
                                    <AlertDescription>
                                        Browser opened. Complete the authorization, then return here.
                                    </AlertDescription>
                                </Alert>
                                <div className='flex items-center gap-2 text-xs text-muted-foreground break-all bg-muted p-2 rounded'>
                                    <ExternalLink className='h-3 w-3 shrink-0' />
                                    <a href={authUrl} target='_blank' rel='noreferrer' className='underline hover:text-foreground'>
                                        {authUrl}
                                    </a>
                                </div>
                                <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                                    <Loader2 className='h-4 w-4 animate-spin' />
                                    Waiting for authorization...
                                </div>
                                <Button variant='outline' size='sm' onClick={() => window.open(authUrl, '_blank')}>
                                    <ExternalLink className='h-3 w-3 mr-1' />
                                    Re-open browser
                                </Button>
                            </div>
                        ) : (
                            <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                                <Loader2 className='h-4 w-4 animate-spin' />
                                Starting login process...
                            </div>
                        )}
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
