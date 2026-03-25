import { useState, useEffect, useRef } from 'react'
import { router } from '@inertiajs/react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import {
    CheckCircle2, XCircle, Loader2,
    ExternalLink, Cable,
} from 'lucide-react'
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'

// ── Step indicator ────────────────────────────────────────────────────────────

function StepIndicator({ current }) {
    const steps = ['Install', 'Login', 'Tunnel']
    return (
        <div className='flex items-center justify-center gap-2 mb-6'>
            {steps.map((label, i) => {
                const n = i + 1
                const done = current > n
                const active = current === n
                return (
                    <div key={n} className='flex items-center gap-2'>
                        <div className={`flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold border-2 transition-colors ${
                            done
                                ? 'bg-primary border-primary text-primary-foreground'
                                : active
                                    ? 'border-primary text-primary'
                                    : 'border-muted-foreground/30 text-muted-foreground'
                        }`}>
                            {done ? <CheckCircle2 className='h-3.5 w-3.5' /> : n}
                        </div>
                        <span className={`text-xs ${active ? 'font-medium text-foreground' : 'text-muted-foreground'}`}>
                            {label}
                        </span>
                        {i < steps.length - 1 && (
                            <div className={`h-px w-8 ${current > n ? 'bg-primary' : 'bg-muted-foreground/20'}`} />
                        )}
                    </div>
                )
            })}
        </div>
    )
}

// ── Step 1: Install ───────────────────────────────────────────────────────────

function Step1Install({ installed, version, onNext }) {
    const [installing, setInstalling] = useState(false)
    const [lines, setLines] = useState([])
    const [done, setDone] = useState(false)
    const logRef = useRef(null)

    useEffect(() => {
        if (logRef.current) logRef.current.scrollTop = logRef.current.scrollHeight
    }, [lines])

    const handleInstall = () => {
        setInstalling(true)
        setLines([])
        const source = new EventSource(route('setup.install.stream'))
        source.onmessage = (e) => {
            if (e.data === '__done__') {
                source.close()
                setInstalling(false)
                setDone(true)
                setTimeout(onNext, 1200)
                return
            }
            setLines((prev) => [...prev, e.data])
        }
        source.onerror = () => { source.close(); setInstalling(false) }
    }

    if (installed && !done) {
        return (
            <div className='space-y-4'>
                <Alert>
                    <CheckCircle2 className='h-4 w-4 text-green-500' />
                    <AlertDescription className='flex items-center gap-2'>
                        cloudflared is installed
                        {version && <Badge variant='secondary' className='font-mono text-xs'>{version}</Badge>}
                    </AlertDescription>
                </Alert>
                <Button className='w-full' onClick={onNext}>Next →</Button>
            </div>
        )
    }

    if (done) {
        return (
            <Alert>
                <CheckCircle2 className='h-4 w-4 text-green-500' />
                <AlertDescription>Installation complete! Continuing...</AlertDescription>
            </Alert>
        )
    }

    if (!installing) {
        return (
            <div className='space-y-4'>
                <Alert variant='destructive'>
                    <XCircle className='h-4 w-4' />
                    <AlertDescription>cloudflared was not found on your system.</AlertDescription>
                </Alert>
                <Button className='w-full' onClick={handleInstall}>Install cloudflared</Button>
            </div>
        )
    }

    return (
        <div className='space-y-3'>
            <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                <Loader2 className='h-4 w-4 animate-spin' />
                Installing cloudflared...
            </div>
            <div ref={logRef} className='h-40 overflow-y-auto rounded-md bg-zinc-950 p-3 font-mono text-xs text-zinc-300'>
                {lines.map((line, i) => <div key={i}>{line}</div>)}
            </div>
        </div>
    )
}

// ── Step 2: Login ─────────────────────────────────────────────────────────────

function Step2Login({ loggedIn: initialLoggedIn, onNext }) {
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
        await axios.post(route('setup.login'))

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
                    window.open(data.url, '_blank')
                    loginPollRef.current = setInterval(async () => {
                        try {
                            const { data: d } = await axios.get(route('setup.login.check'))
                            if (d.logged_in) {
                                clearInterval(loginPollRef.current)
                                setLoggedIn(true)
                                setWaiting(false)
                                setTimeout(onNext, 1000)
                            }
                        } catch { /* ignore */ }
                    }, 2000)
                }
            } catch { /* ignore */ }
        }, 1000)
    }

    if (loginError) {
        return (
            <div className='space-y-3'>
                <Alert variant='destructive'>
                    <XCircle className='h-4 w-4' />
                    <AlertDescription>{loginError}</AlertDescription>
                </Alert>
                <Button variant='outline' className='w-full' onClick={handleLogin}>Retry</Button>
            </div>
        )
    }

    if (loggedIn) {
        return (
            <Alert>
                <CheckCircle2 className='h-4 w-4 text-green-500' />
                <AlertDescription className='flex items-center justify-between'>
                    <span>Already logged in to Cloudflare.</span>
                    <Button size='sm' className='ml-4' onClick={onNext}>Next →</Button>
                </AlertDescription>
            </Alert>
        )
    }

    if (waiting) {
        return (
            <div className='space-y-3'>
                {authUrl ? (
                    <>
                        <Alert>
                            <CheckCircle2 className='h-4 w-4 text-blue-500' />
                            <AlertDescription>
                                Browser opened. Complete the authorization, then return here.
                            </AlertDescription>
                        </Alert>
                        <div className='flex items-center gap-2 text-xs text-muted-foreground break-all bg-muted p-2 rounded'>
                            <ExternalLink className='h-3 w-3 shrink-0' />
                            <a href={authUrl} target='_blank' rel='noreferrer' className='underline hover:text-foreground'>{authUrl}</a>
                        </div>
                        <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                            <Loader2 className='h-4 w-4 animate-spin' />
                            Waiting for authorization...
                        </div>
                        <Button variant='outline' size='sm' onClick={() => window.open(authUrl, '_blank')}>
                            <ExternalLink className='h-3 w-3 mr-1' /> Re-open browser
                        </Button>
                    </>
                ) : (
                    <div className='flex items-center gap-2 text-sm text-muted-foreground'>
                        <Loader2 className='h-4 w-4 animate-spin' />
                        Starting login process...
                    </div>
                )}
            </div>
        )
    }

    return (
        <div className='space-y-4'>
            <p className='text-sm text-muted-foreground'>
                Click below to open a browser window and authorize TunnelManager with your Cloudflare account.
            </p>
            <Button className='w-full' onClick={handleLogin}>Login to Cloudflare</Button>
        </div>
    )
}

// ── Step 3: Tunnel ────────────────────────────────────────────────────────────

const createSchema = z.object({
    label: z.string().min(1),
    domain: z.string().min(1),
    tunnel_name: z.string().min(1),
})

const selectSchema = z.object({
    label: z.string().min(1),
    domain: z.string().min(1),
    tunnel_uuid: z.string().min(1),
    tunnel_name: z.string().min(1),
})

function Step3Tunnel({ tunnels, onDone }) {
    const [creating, setCreating] = useState(false)
    const [selecting, setSelecting] = useState(false)
    const [selectedTunnel, setSelectedTunnel] = useState(null)

    const createForm = useForm({ resolver: zodResolver(createSchema) })
    const selectForm = useForm({ resolver: zodResolver(selectSchema) })

    const onCreateSubmit = async (data) => {
        setCreating(true)
        try {
            await axios.post(route('setup.tunnel.create'), data)
            onDone()
        } finally {
            setCreating(false)
        }
    }

    const onSelectTunnel = (value) => {
        const tunnel = tunnels.find((t) => t.id === value)
        if (tunnel) {
            setSelectedTunnel(tunnel)
            selectForm.setValue('tunnel_uuid', tunnel.id)
            selectForm.setValue('tunnel_name', tunnel.name)
        }
    }

    const onSelectSubmit = async (data) => {
        setSelecting(true)
        try {
            await axios.post(route('setup.tunnel.select'), data)
            onDone()
        } finally {
            setSelecting(false)
        }
    }

    return (
        <Tabs defaultValue={tunnels.length > 0 ? 'existing' : 'create'}>
            <TabsList className='w-full'>
                <TabsTrigger value='create' className='flex-1'>Create New</TabsTrigger>
                <TabsTrigger value='existing' className='flex-1' disabled={tunnels.length === 0}>
                    Use Existing {tunnels.length > 0 ? `(${tunnels.length})` : ''}
                </TabsTrigger>
            </TabsList>

            <TabsContent value='create' className='pt-4'>
                <form onSubmit={createForm.handleSubmit(onCreateSubmit)} className='space-y-3'>
                    <div className='space-y-1.5'>
                        <Label>Label</Label>
                        <Input placeholder='My Tunnel' {...createForm.register('label')} />
                    </div>
                    <div className='space-y-1.5'>
                        <Label>Tunnel Name</Label>
                        <Input placeholder='my-tunnel' {...createForm.register('tunnel_name')} />
                    </div>
                    <div className='space-y-1.5'>
                        <Label>Domain</Label>
                        <Input placeholder='dev.example.com' {...createForm.register('domain')} />
                    </div>
                    <Button type='submit' className='w-full' disabled={creating}>
                        {creating ? <Loader2 className='mr-2 h-4 w-4 animate-spin' /> : null}
                        Create Tunnel →
                    </Button>
                </form>
            </TabsContent>

            <TabsContent value='existing' className='pt-4'>
                <form onSubmit={selectForm.handleSubmit(onSelectSubmit)} className='space-y-3'>
                    <div className='space-y-1.5'>
                        <Label>Existing Tunnel</Label>
                        <Select onValueChange={onSelectTunnel}>
                            <SelectTrigger>
                                <SelectValue placeholder='Select a tunnel...' />
                            </SelectTrigger>
                            <SelectContent>
                                {tunnels.map((t) => (
                                    <SelectItem key={t.id} value={t.id}>{t.name}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className='space-y-1.5'>
                        <Label>Label</Label>
                        <Input placeholder='My Tunnel' {...selectForm.register('label')} />
                    </div>
                    <div className='space-y-1.5'>
                        <Label>Domain</Label>
                        <Input placeholder='dev.example.com' {...selectForm.register('domain')} />
                    </div>
                    <Button type='submit' className='w-full' disabled={selecting || !selectedTunnel}>
                        {selecting ? <Loader2 className='mr-2 h-4 w-4 animate-spin' /> : null}
                        Use This Tunnel →
                    </Button>
                </form>
            </TabsContent>
        </Tabs>
    )
}

// ── Main modal ────────────────────────────────────────────────────────────────

export function SetupWizardModal({ open, onOpenChange }) {
    const [step, setStep] = useState(null) // null = loading
    const [status, setStatus] = useState(null)

    useEffect(() => {
        if (!open) return
        setStep(null)
        axios.get(route('setup.status')).then(({ data }) => {
            setStatus(data)
            if (!data.installed) setStep(1)
            else if (!data.logged_in) setStep(2)
            else setStep(3)
        })
    }, [open])

    const handleDone = () => {
        onOpenChange(false)
        router.reload({ only: ['configs'] })
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className='sm:max-w-md'>
                <DialogHeader>
                    <DialogTitle className='flex items-center gap-2'>
                        <Cable className='h-4 w-4' />
                        Add Tunnel
                    </DialogTitle>
                </DialogHeader>

                {step === null ? (
                    <div className='flex justify-center py-8'>
                        <Loader2 className='h-6 w-6 animate-spin text-muted-foreground' />
                    </div>
                ) : (
                    <>
                        <StepIndicator current={step} />

                        {step === 1 && (
                            <Step1Install
                                installed={status?.installed ?? false}
                                version={status?.version ?? null}
                                onNext={() => setStep(2)}
                            />
                        )}
                        {step === 2 && (
                            <Step2Login
                                loggedIn={status?.logged_in ?? false}
                                onNext={() => setStep(3)}
                            />
                        )}
                        {step === 3 && (
                            <Step3Tunnel
                                tunnels={status?.tunnels ?? []}
                                onDone={handleDone}
                            />
                        )}
                    </>
                )}
            </DialogContent>
        </Dialog>
    )
}
