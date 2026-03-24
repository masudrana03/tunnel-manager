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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'

const stockAdjustmentSchema = z.object({
    type: z.enum(['adjustment', 'purchase', 'return']),
    quantity_change: z.string().refine((val) => parseInt(val) !== 0, 'Quantity change cannot be zero.'),
    note: z.string().optional(),
})

export function StockAdjustmentDialog({ open, onOpenChange, currentRow }) {
    if (!currentRow) return null

    const form = useForm({
        resolver: zodResolver(stockAdjustmentSchema),
        defaultValues: {
            type: 'adjustment',
            quantity_change: '',
            note: '',
        },
    })

    function onSubmit(data) {
        router.post(route('pos.products.adjust-stock', currentRow.id), data, {
            onSuccess: () => {
                toast.success('Stock adjusted successfully!')
                onOpenChange()
                form.reset()
            },
            onError: (errors) => {
                Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
            },
        })
    }

    const adjustmentType = form.watch('type')

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className='sm:max-w-[500px]'>
                <DialogHeader>
                    <DialogTitle>Adjust Stock</DialogTitle>
                    <DialogDescription>
                        Adjust stock level for <strong>{currentRow.name}</strong>
                        <br />
                        Current stock: <strong>{currentRow.stock_quantity}</strong>
                    </DialogDescription>
                </DialogHeader>
                <Form {...form}>
                    <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-4'>
                        <FormField
                            control={form.control}
                            name='type'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Adjustment Type</FormLabel>
                                    <Select onValueChange={field.onChange} defaultValue={field.value}>
                                        <FormControl>
                                            <SelectTrigger>
                                                <SelectValue placeholder='Select type' />
                                            </SelectTrigger>
                                        </FormControl>
                                        <SelectContent>
                                            <SelectItem value='adjustment'>Manual Adjustment</SelectItem>
                                            <SelectItem value='purchase'>Purchase (Add Stock)</SelectItem>
                                            <SelectItem value='return'>Return (Add Stock)</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='quantity_change'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>
                                        Quantity Change
                                        {adjustmentType === 'adjustment' && ' (positive or negative)'}
                                        {adjustmentType !== 'adjustment' && ' (positive only)'}
                                    </FormLabel>
                                    <FormControl>
                                        <Input
                                            type='number'
                                            placeholder={adjustmentType === 'adjustment' ? '-10 or 10' : '10'}
                                            {...field}
                                        />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />

                        <FormField
                            control={form.control}
                            name='note'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Note (Optional)</FormLabel>
                                    <FormControl>
                                        <Textarea
                                            placeholder='Reason for adjustment...'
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
                            <Button type='submit'>Adjust Stock</Button>
                        </DialogFooter>
                    </form>
                </Form>
            </DialogContent>
        </Dialog>
    )
}
