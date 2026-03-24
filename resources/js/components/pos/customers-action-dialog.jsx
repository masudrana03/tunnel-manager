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

const customerFormSchema = z.object({
    name: z.string().min(1, 'Customer name is required.'),
    email: z.string().email('Invalid email address.').optional().or(z.literal('')),
    phone: z.string().optional(),
    address: z.string().optional(),
    notes: z.string().optional(),
})

export function CustomersActionDialog({ open, onOpenChange, currentRow }) {
    const isEdit = Boolean(currentRow)

    const form = useForm({
        resolver: zodResolver(customerFormSchema),
        defaultValues: currentRow ?? {
            name: '',
            email: '',
            phone: '',
            address: '',
            notes: '',
        },
    })

    function onSubmit(data) {
        const formData = {
            ...data,
            email: data.email || null,
        }

        if (isEdit) {
            router.put(route('pos.customers.update', currentRow.id), formData, {
                onSuccess: () => {
                    toast.success('Customer updated successfully!')
                    onOpenChange()
                    form.reset()
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
                },
            })
        } else {
            router.post(route('pos.customers.store'), formData, {
                onSuccess: () => {
                    toast.success('Customer created successfully!')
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
                    <DialogTitle>{isEdit ? 'Edit Customer' : 'Add New Customer'}</DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? 'Update the customer details below.'
                            : 'Fill in the information to create a new customer.'}
                    </DialogDescription>
                </DialogHeader>
                <Form {...form}>
                    <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-4'>
                        <FormField
                            control={form.control}
                            name='name'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Customer Name</FormLabel>
                                    <FormControl>
                                        <Input placeholder='John Doe' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='email'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Email</FormLabel>
                                    <FormControl>
                                        <Input type='email' placeholder='john@example.com' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='phone'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Phone</FormLabel>
                                    <FormControl>
                                        <Input placeholder='+1 555-0100' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='address'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Address</FormLabel>
                                    <FormControl>
                                        <Input placeholder='123 Main St, City, State' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='notes'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Notes</FormLabel>
                                    <FormControl>
                                        <Textarea
                                            placeholder='Additional notes...'
                                            className='resize-none'
                                            rows={2}
                                            {...field}
                                        />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <DialogFooter>
                            <Button type='button' variant='outline' onClick={onOpenChange}>
                                Cancel
                            </Button>
                            <Button type='submit'>
                                {isEdit ? 'Save changes' : 'Create customer'}
                            </Button>
                        </DialogFooter>
                    </form>
                </Form>
            </DialogContent>
        </Dialog>
    )
}
