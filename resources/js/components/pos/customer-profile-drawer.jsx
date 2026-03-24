import { useState } from 'react'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { Star, Wallet, ShoppingBag, Calendar, Mail, Phone, MapPin, Plus } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'

export function CustomerProfileDrawer({ open, onOpenChange, customer }) {
    const [creditAmount, setCreditAmount] = useState('')

    if (!customer) return null

    const handleAddCredit = () => {
        const amount = parseFloat(creditAmount)
        if (!amount || amount <= 0) {
            toast.error('Please enter a valid amount.')
            return
        }

        router.post(
            route('pos.customers.add-credit', customer.id),
            { amount },
            {
                onSuccess: (response) => {
                    toast.success('Store credit added successfully!')
                    setCreditAmount('')
                    router.reload()
                },
                onError: () => {
                    toast.error('Failed to add store credit.')
                },
            }
        )
    }

    const stats = [
        { label: 'Total Orders', value: customer.orders_count || 0, icon: ShoppingBag },
        { label: 'Loyalty Points', value: customer.loyalty_points || 0, icon: Star },
        { label: 'Store Credit', value: `$${parseFloat(customer.store_credit || 0).toFixed(2)}`, icon: Wallet },
    ]

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className='w-full sm:max-w-lg overflow-y-auto'>
                <SheetHeader>
                    <SheetTitle>Customer Profile</SheetTitle>
                    <SheetDescription>View customer details and order history</SheetDescription>
                </SheetHeader>

                <div className='space-y-6 py-4'>
                    {/* Customer Info */}
                    <div>
                        <h3 className='text-lg font-semibold'>{customer.name}</h3>
                        <div className='mt-2 space-y-1 text-sm text-muted-foreground'>
                            {customer.email && (
                                <div className='flex items-center gap-2'>
                                    <Mail className='h-4 w-4' />
                                    {customer.email}
                                </div>
                            )}
                            {customer.phone && (
                                <div className='flex items-center gap-2'>
                                    <Phone className='h-4 w-4' />
                                    {customer.phone}
                                </div>
                            )}
                            {customer.address && (
                                <div className='flex items-center gap-2'>
                                    <MapPin className='h-4 w-4' />
                                    {customer.address}
                                </div>
                            )}
                            <div className='flex items-center gap-2'>
                                <Calendar className='h-4 w-4' />
                                Joined {new Date(customer.created_at).toLocaleDateString()}
                            </div>
                        </div>
                    </div>

                    {/* Stats */}
                    <div className='grid grid-cols-3 gap-4'>
                        {stats.map((stat) => (
                            <div key={stat.label} className='rounded-lg border p-3'>
                                <stat.icon className='h-4 w-4 text-muted-foreground' />
                                <div className='mt-1 text-2xl font-bold'>{stat.value}</div>
                                <div className='text-xs text-muted-foreground'>{stat.label}</div>
                            </div>
                        ))}
                    </div>

                    {/* Add Store Credit */}
                    <div className='rounded-lg border p-4'>
                        <h4 className='font-semibold'>Add Store Credit</h4>
                        <div className='mt-3 flex gap-2'>
                            <Input
                                type='number'
                                step='0.01'
                                min='0.01'
                                placeholder='Amount'
                                value={creditAmount}
                                onChange={(e) => setCreditAmount(e.target.value)}
                                className='flex-1'
                            />
                            <Button onClick={handleAddCredit} size='sm'>
                                <Plus className='mr-1 h-4 w-4' />
                                Add
                            </Button>
                        </div>
                    </div>

                    {/* Recent Orders */}
                    <div>
                        <h4 className='mb-3 font-semibold'>Recent Orders</h4>
                        {customer.orders?.length > 0 ? (
                            <div className='rounded-md border'>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Order #</TableHead>
                                            <TableHead>Date</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className='text-right'>Total</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {customer.orders.map((order) => (
                                            <TableRow key={order.id}>
                                                <TableCell className='font-mono text-sm'>
                                                    {order.order_number}
                                                </TableCell>
                                                <TableCell className='text-sm text-muted-foreground'>
                                                    {new Date(order.created_at).toLocaleDateString()}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            order.status === 'completed'
                                                                ? 'default'
                                                                : order.status === 'refunded'
                                                                  ? 'destructive'
                                                                  : 'secondary'
                                                        }
                                                    >
                                                        {order.status}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className='text-right font-medium'>
                                                    ${parseFloat(order.total).toFixed(2)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        ) : (
                            <p className='text-sm text-muted-foreground'>No orders yet.</p>
                        )}
                    </div>

                    {/* Notes */}
                    {customer.notes && (
                        <div>
                            <h4 className='mb-2 font-semibold'>Notes</h4>
                            <p className='rounded-md border bg-muted p-3 text-sm'>
                                {customer.notes}
                            </p>
                        </div>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    )
}
