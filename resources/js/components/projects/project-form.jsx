import { z } from 'zod'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { router } from '@inertiajs/react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { Switch } from '@/components/ui/switch'
import { Label } from '@/components/ui/label'
import {
    Form,
    FormControl,
    FormDescription,
    FormField,
    FormItem,
    FormLabel,
    FormMessage,
} from '@/components/ui/form'

const projectSchema = z.object({
    name:        z.string().min(1, 'Name is required.').max(255),
    local_port:  z.coerce.number().int().min(1, 'Port must be at least 1.').max(65535, 'Port must be at most 65535.'),
    hostname:    z.string().min(1, 'Hostname is required.').max(255),
    tunnel_name: z.string().max(255).optional().or(z.literal('')),
    auto_start:  z.boolean().default(false),
    pinned:      z.boolean().default(false),
    notes:       z.string().max(5000).optional().or(z.literal('')),
})

export function ProjectForm({ project = null, submitUrl, method = 'post' }) {
    const form = useForm({
        resolver: zodResolver(projectSchema),
        defaultValues: {
            name:        project?.name ?? '',
            local_port:  project?.local_port ?? '',
            hostname:    project?.hostname ?? '',
            tunnel_name: project?.tunnel_name ?? '',
            auto_start:  project?.auto_start ?? false,
            pinned:      project?.pinned ?? false,
            notes:       project?.notes ?? '',
        },
    })

    function onSubmit(data) {
        const options = {
            onError: (errors) => {
                Object.entries(errors).forEach(([field, message]) => {
                    form.setError(field, { message })
                })
            },
        }

        if (method === 'put') {
            router.put(submitUrl, data, options)
        } else {
            router.post(submitUrl, data, options)
        }
    }

    return (
        <Form {...form}>
            <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-6'>
                <FormField
                    control={form.control}
                    name='name'
                    render={({ field }) => (
                        <FormItem>
                            <FormLabel>Project Name</FormLabel>
                            <FormControl>
                                <Input placeholder='My Laravel App' {...field} />
                            </FormControl>
                            <FormMessage />
                        </FormItem>
                    )}
                />

                <div className='grid grid-cols-1 gap-6 sm:grid-cols-2'>
                    <FormField
                        control={form.control}
                        name='local_port'
                        render={({ field }) => (
                            <FormItem>
                                <FormLabel>Local Port</FormLabel>
                                <FormControl>
                                    <Input
                                        type='number'
                                        min={1}
                                        max={65535}
                                        placeholder='8000'
                                        {...field}
                                    />
                                </FormControl>
                                <FormDescription>Port your local app runs on.</FormDescription>
                                <FormMessage />
                            </FormItem>
                        )}
                    />

                    <FormField
                        control={form.control}
                        name='hostname'
                        render={({ field }) => (
                            <FormItem>
                                <FormLabel>Hostname</FormLabel>
                                <FormControl>
                                    <Input placeholder='dev.yourdomain.com' {...field} />
                                </FormControl>
                                <FormDescription>Public domain for this tunnel.</FormDescription>
                                <FormMessage />
                            </FormItem>
                        )}
                    />
                </div>

                <FormField
                    control={form.control}
                    name='tunnel_name'
                    render={({ field }) => (
                        <FormItem>
                            <FormLabel>Tunnel Name (optional)</FormLabel>
                            <FormControl>
                                <Input placeholder='my-named-tunnel' {...field} />
                            </FormControl>
                            <FormDescription>
                                Cloudflare named tunnel identifier. Leave blank for quick tunnels.
                            </FormDescription>
                            <FormMessage />
                        </FormItem>
                    )}
                />

                <div className='grid grid-cols-1 gap-6 sm:grid-cols-2'>
                    <FormField
                        control={form.control}
                        name='auto_start'
                        render={({ field }) => (
                            <FormItem className='flex flex-row items-center justify-between rounded-lg border p-4'>
                                <div className='space-y-0.5'>
                                    <FormLabel className='text-base'>Auto Start</FormLabel>
                                    <FormDescription>
                                        Start this tunnel when the app launches.
                                    </FormDescription>
                                </div>
                                <FormControl>
                                    <Switch
                                        checked={field.value}
                                        onCheckedChange={field.onChange}
                                    />
                                </FormControl>
                            </FormItem>
                        )}
                    />

                    <FormField
                        control={form.control}
                        name='pinned'
                        render={({ field }) => (
                            <FormItem className='flex flex-row items-center justify-between rounded-lg border p-4'>
                                <div className='space-y-0.5'>
                                    <FormLabel className='text-base'>Pinned</FormLabel>
                                    <FormDescription>
                                        Pin to the top of the project list.
                                    </FormDescription>
                                </div>
                                <FormControl>
                                    <Switch
                                        checked={field.value}
                                        onCheckedChange={field.onChange}
                                    />
                                </FormControl>
                            </FormItem>
                        )}
                    />
                </div>

                <FormField
                    control={form.control}
                    name='notes'
                    render={({ field }) => (
                        <FormItem>
                            <FormLabel>Notes (optional)</FormLabel>
                            <FormControl>
                                <Textarea
                                    placeholder='Any notes about this project...'
                                    className='resize-none'
                                    rows={3}
                                    {...field}
                                />
                            </FormControl>
                            <FormMessage />
                        </FormItem>
                    )}
                />

                <div className='flex gap-3'>
                    <Button type='submit' disabled={form.formState.isSubmitting}>
                        {project ? 'Update Project' : 'Create Project'}
                    </Button>
                    <Button
                        type='button'
                        variant='outline'
                        onClick={() => router.visit(route('projects.index'))}
                    >
                        Cancel
                    </Button>
                </div>
            </form>
        </Form>
    )
}
