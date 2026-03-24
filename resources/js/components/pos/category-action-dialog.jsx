import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import {
    Form,
    FormControl,
    FormField,
    FormItem,
    FormLabel,
    FormMessage,
} from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { Switch } from '@/components/ui/switch'

const categoryFormSchema = z.object({
    name: z.string().min(1, 'Category name is required.'),
    color: z.string().regex(/^#[0-9A-Fa-f]{6}$/, 'Invalid hex color. Use format #RRGGBB').optional().or(z.literal('')),
    description: z.string().optional(),
    is_active: z.boolean().optional(),
    sort_order: z.string().optional(),
})

export function CategoryActionDialog({ open, onOpenChange, currentRow }) {
    const isEdit = Boolean(currentRow)

    const form = useForm({
        resolver: zodResolver(categoryFormSchema),
        defaultValues: currentRow ?? {
            name: '',
            color: '',
            description: '',
            is_active: true,
            sort_order: '0',
        },
    })

    function onSubmit(data) {
        const formData = {
            ...data,
            color: data.color || null,
            sort_order: data.sort_order ? parseInt(data.sort_order) : 0,
        }

        if (isEdit) {
            router.put(route('pos.categories.update', currentRow.id), formData, {
                onSuccess: () => {
                    toast.success('Category updated successfully!')
                    onOpenChange()
                    form.reset()
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
                },
            })
        } else {
            router.post(route('pos.categories.store'), formData, {
                onSuccess: () => {
                    toast.success('Category created successfully!')
                    onOpenChange()
                    form.reset()
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
                },
            })
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className='sm:max-w-[500px]'>
                <DialogHeader>
                    <DialogTitle>{isEdit ? 'Edit Category' : 'Add New Category'}</DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? 'Update the category details below.'
                            : 'Fill in the information to create a new category.'}
                    </DialogDescription>
                </DialogHeader>
                <Form {...form}>
                    <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-4'>
                        <FormField
                            control={form.control}
                            name='name'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Category Name</FormLabel>
                                    <FormControl>
                                        <Input placeholder='e.g., Beverages' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='color'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Color (Optional)</FormLabel>
                                    <FormControl>
                                        <div className='flex items-center gap-2'>
                                            <Input
                                                type='color'
                                                className='h-10 w-16 p-1'
                                                {...field}
                                            />
                                            <Input
                                                placeholder='#RRGGBB'
                                                className='flex-1 font-mono'
                                                {...field}
                                            />
                                        </div>
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='description'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Description</FormLabel>
                                    <FormControl>
                                        <Textarea
                                            placeholder='Category description...'
                                            className='resize-none'
                                            rows={2}
                                            {...field}
                                        />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <div className='grid grid-cols-2 gap-4'>
                            <FormField
                                control={form.control}
                                name='sort_order'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Sort Order</FormLabel>
                                        <FormControl>
                                            <Input type='number' placeholder='0' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={form.control}
                                name='is_active'
                                render={({ field }) => (
                                    <FormItem className='flex flex-row items-center justify-between rounded-lg border p-3 shadow-sm'>
                                        <div className='space-y-0.5'>
                                            <FormLabel>Active</FormLabel>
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

                        <DialogFooter>
                            <Button type='button' variant='outline' onClick={onOpenChange}>
                                Cancel
                            </Button>
                            <Button type='submit'>
                                {isEdit ? 'Save changes' : 'Create category'}
                            </Button>
                        </DialogFooter>
                    </form>
                </Form>
            </DialogContent>
        </Dialog>
    )
}
