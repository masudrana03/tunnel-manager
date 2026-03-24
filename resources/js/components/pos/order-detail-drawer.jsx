import { useState } from 'react'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { X, Eye, DollarSign } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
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
import { Textarea } from '@/components/ui/textarea'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import { Label } from '@/components/ui/label'

const statusVariantMap = {
    pending: 'secondary',
    completed: 'default',
    voided: 'destructive',
    held: 'outline',
    refunded: 'destructive',
}

export function OrderDetailDrawer({ open, onOpenChange, order }) {
    const [refundDialogOpen, setRefundDialogOpen] = useState(false)
    const [refundReason, setRefundReason] = useState('')

    if (!order) return null

    const handleRefund = () => {
        router.post(
            route('pos.orders.refund', order.id),
            { reason: refundReason },
            {
                onSuccess: () => {
                    toast.success('Order refunded successfully!')
                    setRefundDialogOpen(false)
                    onOpenChange()
                    router.reload()
                },
                onError: () => {
                    toast.error('Failed to refund order.')
                },
            }
        )
    }

    const handleVoid = () => {
        router.post(
            route('pos.orders.void', order.id),
            {},
            {
                onSuccess: () => {
                    toast.success('Order voided successfully!')
                    onOpenChange()
                    router.reload()
                },
                onError: () => {
                    toast.error('Failed to void order.')
                },
            }
        )
    }

    const subtotal = parseFloat(order.subtotal || 0)
    const discount = parseFloat(order.discount_amount || 0)
    const tax = parseFloat(order.tax_amount || 0)
    const total = parseFloat(order.total || 0)

    return (
        <>
            <Sheet open={open} onOpenChange={onOpenChange}>
                <SheetContent className='w-full sm:max-w-2xl overflow-y-auto'>
                    <SheetHeader>
                        <SheetTitle>Order Details</SheetTitle>
                        <SheetDescription>View complete order information</SheetDescription>
                    </SheetHeader>

                    <div className='space-y-6 py-4'>
                        {/* Order Header */}
                        <div className='flex items-center justify-between'>
                            <div>
                                <h3 className='text-lg font-semibold'>{order.order_number}</h3>
                                <p className='text-sm text-muted-foreground'>
                                    {new Date(order.created_at).toLocaleString()}
                                </p>
                            </div>
                            <Badge variant={statusVariantMap[order.status] ?? 'secondary'} className='capitalize'>
                                {order.status}
                            </Badge>
                        </div>

                        {/* Customer Info */}
                        <div>
                            <h4 className='mb-2 font-semibold'>Customer</h4>
                            {order.customer ? (
                                <div className='rounded-lg border p-3'>
                                    <p className='font-medium'>{order.customer.name}</p>
                                    {order.customer.email && (
                                        <p className='text-sm text-muted-foreground'>{order.customer.email}</p>
                                    )}
                                    {order.customer.phone && (
                                        <p className='text-sm text-muted-foreground'>{order.customer.phone}</p>
                                    )}
                                </div>
                            ) : (
                                <p className='text-sm text-muted-foreground'>Walk-in customer</p>
                            )}
                        </div>

                        {/* Order Items */}
                        <div>
                            <h4 className='mb-2 font-semibold'>Items</h4>
                            <div className='rounded-md border'>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Product</TableHead>
                                            <TableHead className='text-right'>Qty</TableHead>
                                            <TableHead className='text-right'>Unit Price</TableHead>
                                            <TableHead className='text-right'>Total</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {order.order_items?.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell>
                                                    <div>
                                                        <p className='font-medium'>{item.product_name}</p>
                                                        <p className='text-xs text-muted-foreground'>{item.product_sku}</p>
                                                    </div>
                                                </TableCell>
                                                <TableCell className='text-right'>{item.quantity}</TableCell>
                                                <TableCell className='text-right'>
                                                    ${parseFloat(item.unit_price).toFixed(2)}
                                                </TableCell>
                                                <TableCell className='text-right font-medium'>
                                                    ${parseFloat(item.line_total).toFixed(2)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </div>

                        {/* Order Totals */}
                        <div className='space-y-2'>
                            <div className='flex justify-between text-sm'>
                                <span>Subtotal</span>
                                <span>${subtotal.toFixed(2)}</span>
                            </div>
                            {discount > 0 && (
                                <div className='flex justify-between text-sm text-muted-foreground'>
                                    <span>Discount</span>
                                    <span>-${discount.toFixed(2)}</span>
                                </div>
                            )}
                            {tax > 0 && (
                                <div className='flex justify-between text-sm text-muted-foreground'>
                                    <span>Tax</span>
                                    <span>${tax.toFixed(2)}</span>
                                </div>
                            )}
                            <div className='flex justify-between text-lg font-bold'>
                                <span>Total</span>
                                <span>${total.toFixed(2)}</span>
                            </div>
                        </div>

                        {/* Payments */}
                        <div>
                            <h4 className='mb-2 font-semibold'>Payments</h4>
                            <div className='space-y-2'>
                                {order.payments?.map((payment) => (
                                    <div key={payment.id} className='flex items-center justify-between rounded-lg border p-3'>
                                        <div className='flex items-center gap-2'>
                                            <DollarSign className='h-4 w-4 text-muted-foreground' />
                                            <span className='capitalize'>{payment.method}</span>
                                        </div>
                                        <span className='font-medium'>
                                            ${parseFloat(payment.amount).toFixed(2)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Notes */}
                        {order.notes && (
                            <div>
                                <h4 className='mb-2 font-semibold'>Notes</h4>
                                <p className='rounded-md border bg-muted p-3 text-sm'>{order.notes}</p>
                            </div>
                        )}

                        {/* Actions */}
                        <div className='flex gap-2'>
                            {order.status === 'completed' && (
                                <Button
                                    variant='destructive'
                                    onClick={() => setRefundDialogOpen(true)}
                                    className='flex-1'
                                >
                                    Refund Order
                                </Button>
                            )}
                            {(order.status === 'pending' || order.status === 'held') && (
                                <Button variant='destructive' onClick={handleVoid} className='flex-1'>
                                    Void Order
                                </Button>
                            )}
                        </div>
                    </div>
                </SheetContent>
            </Sheet>

            {/* Refund Dialog */}
            <Dialog open={refundDialogOpen} onOpenChange={setRefundDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Refund Order</DialogTitle>
                        <DialogDescription>
                            Are you sure you want to refund order <strong>{order.order_number}</strong>?
                            This will restore inventory and deduct loyalty points.
                        </DialogDescription>
                    </DialogHeader>
                    <div className='space-y-4 py-4'>
                        <div>
                            <Label htmlFor='reason'>Reason (Optional)</Label>
                            <Textarea
                                id='reason'
                                placeholder='Enter refund reason...'
                                value={refundReason}
                                onChange={(e) => setRefundReason(e.target.value)}
                                rows={3}
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant='outline' onClick={() => setRefundDialogOpen(false)}>
                            Cancel
                        </Button>
                        <Button variant='destructive' onClick={handleRefund}>
                            Confirm Refund
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    )
}
