import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useState } from 'react'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { Package, Upload } from 'lucide-react'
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
import { Switch } from '@/components/ui/switch'

const productFormSchema = z.object({
    name: z.string().min(1, 'Product name is required.'),
    sku: z.string().min(1, 'SKU is required.'),
    barcode: z.string().optional(),
    category_id: z.string().optional(),
    price: z.string().min(1, 'Price is required.'),
    cost_price: z.string().optional(),
    stock_quantity: z.string().optional(),
    low_stock_threshold: z.string().optional(),
    description: z.string().optional(),
    is_active: z.boolean().optional(),
    is_trackable: z.boolean().optional(),
})

export function ProductsActionDialog({ open, onOpenChange, currentRow, categories }) {
    const isEdit = Boolean(currentRow)
    const [imagePreview, setImagePreview] = useState(currentRow?.image_path ? `/storage/${currentRow.image_path}` : null)
    const [imageFile, setImageFile] = useState(null)

    const form = useForm({
        resolver: zodResolver(productFormSchema),
        defaultValues: currentRow ?? {
            name: '',
            sku: '',
            barcode: '',
            category_id: '',
            price: '',
            cost_price: '',
            stock_quantity: '',
            low_stock_threshold: '5',
            description: '',
            is_active: true,
            is_trackable: true,
        },
    })

    const handleImageChange = (e) => {
        const file = e.target.files?.[0]
        if (file) {
            setImageFile(file)
            setImagePreview(URL.createObjectURL(file))
        }
    }

    function onSubmit(data) {
        const formData = new FormData()

        Object.entries(data).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                formData.append(key, value)
            }
        })

        if (imageFile) {
            formData.append('image', imageFile)
        }

        formData.append('is_active', data.is_active ? '1' : '0')
        formData.append('is_trackable', data.is_trackable ? '1' : '0')

        if (isEdit) {
            formData.append('_method', 'PUT')
            router.post(route('pos.products.update', currentRow.id), formData, {
                onSuccess: () => {
                    toast.success('Product updated successfully!')
                    onOpenChange()
                    form.reset()
                    setImagePreview(null)
                    setImageFile(null)
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
                },
            })
        } else {
            router.post(route('pos.products.store'), formData, {
                onSuccess: () => {
                    toast.success('Product created successfully!')
                    onOpenChange()
                    form.reset()
                    setImagePreview(null)
                    setImageFile(null)
                },
                onError: (errors) => {
                    Object.entries(errors).forEach(([k, v]) => form.setError(k, { message: v }))
                },
            })
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className='sm:max-w-[600px] max-h-[90vh] overflow-y-auto'>
                <DialogHeader>
                    <DialogTitle>{isEdit ? 'Edit Product' : 'Add New Product'}</DialogTitle>
                    <DialogDescription>
                        {isEdit
                            ? 'Update the product details below.'
                            : 'Fill in the information to create a new product.'}
                    </DialogDescription>
                </DialogHeader>
                <Form {...form}>
                    <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-4'>
                        <div className='grid grid-cols-2 gap-4'>
                            <FormField
                                control={form.control}
                                name='name'
                                render={({ field }) => (
                                    <FormItem className='col-span-2'>
                                        <FormLabel>Product Name</FormLabel>
                                        <FormControl>
                                            <Input placeholder='Product name' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={form.control}
                                name='sku'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>SKU</FormLabel>
                                        <FormControl>
                                            <Input placeholder='SKU-001' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={form.control}
                                name='barcode'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Barcode</FormLabel>
                                        <FormControl>
                                            <Input placeholder='123456789' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        </div>

                        <div className='grid grid-cols-2 gap-4'>
                            <FormField
                                control={form.control}
                                name='category_id'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Category</FormLabel>
                                        <Select onValueChange={field.onChange} defaultValue={field.value}>
                                            <FormControl>
                                                <SelectTrigger>
                                                    <SelectValue placeholder='Select category' />
                                                </SelectTrigger>
                                            </FormControl>
                                            <SelectContent>
                                                {categories.map((cat) => (
                                                    <SelectItem key={cat.id} value={String(cat.id)}>
                                                        {cat.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={form.control}
                                name='price'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Selling Price</FormLabel>
                                        <FormControl>
                                            <Input type='number' step='0.01' placeholder='0.00' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        </div>

                        <div className='grid grid-cols-3 gap-4'>
                            <FormField
                                control={form.control}
                                name='cost_price'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Cost Price</FormLabel>
                                        <FormControl>
                                            <Input type='number' step='0.01' placeholder='0.00' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            {!isEdit && (
                                <FormField
                                    control={form.control}
                                    name='stock_quantity'
                                    render={({ field }) => (
                                        <FormItem>
                                            <FormLabel>Initial Stock</FormLabel>
                                            <FormControl>
                                                <Input type='number' placeholder='0' {...field} />
                                            </FormControl>
                                            <FormMessage />
                                        </FormItem>
                                    )}
                                />
                            )}
                            <FormField
                                control={form.control}
                                name='low_stock_threshold'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Low Stock Alert</FormLabel>
                                        <FormControl>
                                            <Input type='number' placeholder='5' {...field} />
                                        </FormControl>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        </div>

                        <FormField
                            control={form.control}
                            name='description'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Description</FormLabel>
                                    <FormControl>
                                        <Textarea
                                            placeholder='Product description...'
                                            className='resize-none'
                                            rows={3}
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
                                name='is_active'
                                render={({ field }) => (
                                    <FormItem className='flex flex-row items-center justify-between rounded-lg border p-3 shadow-sm'>
                                        <div className='space-y-0.5'>
                                            <FormLabel>Active</FormLabel>
                                            <p className='text-xs text-muted-foreground'>
                                                Product is visible in terminal
                                            </p>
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
                                name='is_trackable'
                                render={({ field }) => (
                                    <FormItem className='flex flex-row items-center justify-between rounded-lg border p-3 shadow-sm'>
                                        <div className='space-y-0.5'>
                                            <FormLabel>Track Inventory</FormLabel>
                                            <p className='text-xs text-muted-foreground'>
                                                Track stock changes
                                            </p>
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
                            name='image'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Product Image</FormLabel>
                                    <FormControl>
                                        <div className='flex items-center gap-4'>
                                            <div className='flex h-20 w-20 items-center justify-center rounded-md border border-dashed'>
                                                {imagePreview ? (
                                                    <img
                                                        src={imagePreview}
                                                        alt='Preview'
                                                        className='h-full w-full rounded-md object-cover'
                                                    />
                                                ) : (
                                                    <Package className='h-8 w-8 text-muted-foreground' />
                                                )}
                                            </div>
                                            <div className='flex-1'>
                                                <Input
                                                    type='file'
                                                    accept='image/*'
                                                    onChange={handleImageChange}
                                                    className='cursor-pointer'
                                                />
                                                <p className='mt-1 text-xs text-muted-foreground'>
                                                    Upload product image (max 2MB)
                                                </p>
                                            </div>
                                        </div>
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
                                {isEdit ? 'Save changes' : 'Create product'}
                            </Button>
                        </DialogFooter>
                    </form>
                </Form>
            </DialogContent>
        </Dialog>
    )
}
