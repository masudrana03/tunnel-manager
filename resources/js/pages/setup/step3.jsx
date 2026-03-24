import { useState } from 'react'
import { router } from '@inertiajs/react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { Loader2 } from 'lucide-react'
import SetupLayout from '@/layouts/setup-layout'
import { Button } from '@/components/ui/button'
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

const createSchema = z.object({
    label:       z.string().min(1),
    domain:      z.string().min(1),
    tunnel_name: z.string().min(1),
})

const selectSchema = z.object({
    label:       z.string().min(1),
    domain:      z.string().min(1),
    tunnel_uuid: z.string().min(1),
    tunnel_name: z.string().min(1),
})

function CreateForm() {
    const [loading, setLoading] = useState(false)
    const { register, handleSubmit, formState: { errors } } = useForm({
        resolver: zodResolver(createSchema),
    })

    const onSubmit = async (data) => {
        setLoading(true)
        try {
            await axios.post(route('setup.tunnel.create'), data)
            router.visit(route('setup.done'))
        } finally {
            setLoading(false)
        }
    }

    return (
        <form onSubmit={handleSubmit(onSubmit)} className='space-y-4'>
            <div className='space-y-1.5'>
                <Label htmlFor='label'>Label</Label>
                <Input id='label' placeholder='My Tunnel' {...register('label')} />
                {errors.label && <p className='text-xs text-destructive'>{errors.label.message}</p>}
            </div>
            <div className='space-y-1.5'>
                <Label htmlFor='tunnel_name'>Tunnel Name</Label>
                <Input id='tunnel_name' placeholder='my-tunnel' {...register('tunnel_name')} />
                {errors.tunnel_name && <p className='text-xs text-destructive'>{errors.tunnel_name.message}</p>}
            </div>
            <div className='space-y-1.5'>
                <Label htmlFor='domain'>Domain</Label>
                <Input id='domain' placeholder='dev.example.com' {...register('domain')} />
                {errors.domain && <p className='text-xs text-destructive'>{errors.domain.message}</p>}
            </div>
            <Button type='submit' className='w-full' disabled={loading}>
                {loading ? <Loader2 className='mr-2 h-4 w-4 animate-spin' /> : null}
                Create Tunnel →
            </Button>
        </form>
    )
}

function SelectForm({ tunnels }) {
    const [loading, setLoading] = useState(false)
    const [selectedTunnel, setSelectedTunnel] = useState(null)
    const { register, handleSubmit, setValue, formState: { errors } } = useForm({
        resolver: zodResolver(selectSchema),
    })

    const onSelectTunnel = (value) => {
        const tunnel = tunnels.find((t) => t.id === value)
        if (tunnel) {
            setSelectedTunnel(tunnel)
            setValue('tunnel_uuid', tunnel.id)
            setValue('tunnel_name', tunnel.name)
        }
    }

    const onSubmit = async (data) => {
        setLoading(true)
        try {
            await axios.post(route('setup.tunnel.select'), data)
            router.visit(route('setup.done'))
        } finally {
            setLoading(false)
        }
    }

    return (
        <form onSubmit={handleSubmit(onSubmit)} className='space-y-4'>
            <div className='space-y-1.5'>
                <Label>Existing Tunnel</Label>
                <Select onValueChange={onSelectTunnel}>
                    <SelectTrigger>
                        <SelectValue placeholder='Select a tunnel...' />
                    </SelectTrigger>
                    <SelectContent>
                        {tunnels.map((t) => (
                            <SelectItem key={t.id} value={t.id}>
                                {t.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
            <div className='space-y-1.5'>
                <Label htmlFor='select-label'>Label</Label>
                <Input id='select-label' placeholder='My Tunnel' {...register('label')} />
                {errors.label && <p className='text-xs text-destructive'>{errors.label.message}</p>}
            </div>
            <div className='space-y-1.5'>
                <Label htmlFor='select-domain'>Domain</Label>
                <Input id='select-domain' placeholder='dev.example.com' {...register('domain')} />
                {errors.domain && <p className='text-xs text-destructive'>{errors.domain.message}</p>}
            </div>
            <Button type='submit' className='w-full' disabled={loading || !selectedTunnel}>
                {loading ? <Loader2 className='mr-2 h-4 w-4 animate-spin' /> : null}
                Use This Tunnel →
            </Button>
        </form>
    )
}

export default function SetupStep3({ tunnels }) {
    return (
        <SetupLayout currentStep={3}>
            <div className='space-y-4'>
                <div>
                    <h2 className='text-lg font-semibold'>Tunnel Setup</h2>
                    <p className='text-sm text-muted-foreground mt-1'>
                        Create a new named tunnel or use an existing one.
                    </p>
                </div>

                <Tabs defaultValue={tunnels.length > 0 ? 'existing' : 'create'}>
                    <TabsList className='w-full'>
                        <TabsTrigger value='create' className='flex-1'>Create New</TabsTrigger>
                        <TabsTrigger value='existing' className='flex-1' disabled={tunnels.length === 0}>
                            Use Existing {tunnels.length > 0 ? `(${tunnels.length})` : ''}
                        </TabsTrigger>
                    </TabsList>
                    <TabsContent value='create' className='pt-4'>
                        <CreateForm />
                    </TabsContent>
                    <TabsContent value='existing' className='pt-4'>
                        <SelectForm tunnels={tunnels} />
                    </TabsContent>
                </Tabs>
            </div>
        </SetupLayout>
    )
}
