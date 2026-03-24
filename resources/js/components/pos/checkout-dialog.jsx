import { useState, useEffect } from 'react'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { useCartStore } from '@/stores/cart-store'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { Plus, Trash2, Star, Wallet } from 'lucide-react'

export function CheckoutDialog({ open, onOpenChange }) {
    const { subtotal, taxAmount, discountAmount, total, items, customer, clearCart } = useCartStore()
    const [payments, setPayments] = useState([{ method: 'cash', amount: '', reference: '' }])
    const [useLoyaltyPoints, setUseLoyaltyPoints] = useState(false)
    const [useStoreCredit, setUseStoreCredit] = useState(false)
    const [isProcessing, setIsProcessing] = useState(false)

    const totalPayments = payments.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0)
    const remainingAmount = total - totalPayments

    const redeemablePoints = customer ? Math.floor(customer.loyalty_points / 100) : 0
    const redeemableCredit = customer ? Math.min(parseFloat(customer.store_credit || 0), remainingAmount) : 0

    useEffect(() => {
        if (open) {
            setPayments([{ method: 'cash', amount: String(total), reference: '' }])
            setUseLoyaltyPoints(false)
            setUseStoreCredit(false)
        }
    }, [open, total])

    useEffect(() => {
        if (useLoyaltyPoints && redeemablePoints > 0 && remainingAmount > 0) {
            const pointsAmount = Math.min(redeemablePoints, remainingAmount)
            const existingPayment = payments.find((p) => p.method === 'loyalty_points')
            if (existingPayment) {
                setPayments((prev) =>
                    prev.map((p) => (p.method === 'loyalty_points' ? { ...p, amount: String(pointsAmount) } : p))
                )
            } else {
                setPayments((prev) => [...prev, { method: 'loyalty_points', amount: String(pointsAmount), reference: '' }])
            }
        } else if (!useLoyaltyPoints) {
            setPayments((prev) => prev.filter((p) => p.method !== 'loyalty_points'))
        }
    }, [useLoyaltyPoints, redeemablePoints, remainingAmount])

    useEffect(() => {
        if (useStoreCredit && redeemableCredit > 0 && remainingAmount > 0) {
            const existingPayment = payments.find((p) => p.method === 'store_credit')
            if (existingPayment) {
                setPayments((prev) =>
                    prev.map((p) => (p.method === 'store_credit' ? { ...p, amount: String(redeemableCredit) } : p))
                )
            } else {
                setPayments((prev) => [...prev, { method: 'store_credit', amount: String(redeemableCredit), reference: '' }])
            }
        } else if (!useStoreCredit) {
            setPayments((prev) => prev.filter((p) => p.method !== 'store_credit'))
        }
    }, [useStoreCredit, redeemableCredit, remainingAmount])

    const addPaymentRow = () => {
        setPayments([...payments, { method: 'cash', amount: '', reference: '' }])
    }

    const removePaymentRow = (index) => {
        const newPayments = payments.filter((_, i) => i !== index)
        setPayments(newPayments.length > 0 ? newPayments : [{ method: 'cash', amount: '', reference: '' }])
    }

    const updatePayment = (index, field, value) => {
        const newPayments = [...payments]
        newPayments[index][field] = value
        setPayments(newPayments)
    }

    const cashPayment = payments.find((p) => p.method === 'cash')
    const cashAmount = cashPayment ? parseFloat(cashPayment.amount) || 0 : 0
    const change = cashPayment ? cashAmount - total : 0

    const handleSubmit = (e) => {
        e.preventDefault()

        if (totalPayments < total - 0.01) {
            toast.error(`Payment total must be at least $${total.toFixed(2)}`)
            return
        }

        setIsProcessing(true)

        const payload = {
            items: items.map((item) => ({
                product_id: item.product.id,
                quantity: item.quantity,
                unit_price: item.unit_price,
                discount_amount: item.discount_amount || 0,
            })),
            customer_id: customer?.id || null,
            discount_amount: discountAmount,
            tax_amount: taxAmount,
            total,
            note: '',
            payments: payments
                .filter((p) => p.amount && parseFloat(p.amount) > 0)
                .map((p) => ({
                    method: p.method,
                    amount: parseFloat(p.amount),
                    reference: ['cash', 'loyalty_points', 'store_credit'].includes(p.method) ? null : p.reference,
                })),
        }

        router.post(route('pos.orders.store'), payload, {
            onSuccess: () => {
                toast.success('Order completed successfully!')
                clearCart()
                onOpenChange(false)
            },
            onError: (errors) => {
                toast.error('Failed to complete order')
                console.error(errors)
            },
            onFinish: () => {
                setIsProcessing(false)
            },
        })
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className='sm:max-w-lg' showCloseButton={false}>
                <DialogHeader>
                    <DialogTitle>Checkout</DialogTitle>
                </DialogHeader>

                <form onSubmit={handleSubmit} className='space-y-4'>
                    {/* Order Summary */}
                    <div className='space-y-2 text-sm border-b pb-4'>
                        <div className='flex justify-between'>
                            <span className='text-muted-foreground'>Subtotal</span>
                            <span>${Number(subtotal).toFixed(2)}</span>
                        </div>
                        <div className='flex justify-between'>
                            <span className='text-muted-foreground'>Tax</span>
                            <span>${Number(taxAmount).toFixed(2)}</span>
                        </div>
                        {discountAmount > 0 && (
                            <div className='flex justify-between text-green-600'>
                                <span>Discount</span>
                                <span>-${Number(discountAmount).toFixed(2)}</span>
                            </div>
                        )}
                        <div className='flex justify-between text-xl font-bold'>
                            <span>Total</span>
                            <span>${Number(total).toFixed(2)}</span>
                        </div>
                    </div>

                    {/* Customer Balance Display */}
                    {customer && (
                        <div className='flex gap-4 border-b pb-4'>
                            <div className='flex items-center gap-2'>
                                <Switch
                                    checked={useLoyaltyPoints}
                                    onCheckedChange={setUseLoyaltyPoints}
                                    disabled={redeemablePoints <= 0}
                                    id='loyalty'
                                />
                                <Label htmlFor='loyalty' className='flex items-center gap-1 cursor-pointer'>
                                    <Star className='h-4 w-4 text-yellow-500' />
                                    Use Points ({customer.loyalty_points})
                                </Label>
                                {redeemablePoints > 0 && (
                                    <span className='text-sm text-muted-foreground'>
                                        (${redeemablePoints.toFixed(2)})
                                    </span>
                                )}
                            </div>
                            <div className='flex items-center gap-2'>
                                <Switch
                                    checked={useStoreCredit}
                                    onCheckedChange={setUseStoreCredit}
                                    disabled={redeemableCredit <= 0}
                                    id='credit'
                                />
                                <Label htmlFor='credit' className='flex items-center gap-1 cursor-pointer'>
                                    <Wallet className='h-4 w-4 text-green-500' />
                                    Use Credit (${parseFloat(customer.store_credit || 0).toFixed(2)})
                                </Label>
                            </div>
                        </div>
                    )}

                    {/* Split Payments */}
                    <div className='space-y-3'>
                        <div className='flex items-center justify-between'>
                            <Label>Payment Methods</Label>
                            <Button
                                type='button'
                                variant='outline'
                                size='sm'
                                onClick={addPaymentRow}
                                className='h-7'
                            >
                                <Plus className='h-3 w-3 mr-1' />
                                Add
                            </Button>
                        </div>

                        {payments.map((payment, index) => (
                            <div key={index} className='flex gap-2 items-start'>
                                <div className='flex-1 grid grid-cols-[120px,1fr,80px] gap-2'>
                                    <Select
                                        value={payment.method}
                                        onValueChange={(v) => updatePayment(index, 'method', v)}
                                    >
                                        <SelectTrigger className='h-9'>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value='cash'>Cash</SelectItem>
                                            <SelectItem value='card'>Card</SelectItem>
                                            <SelectItem value='ewallet'>E-Wallet</SelectItem>
                                            {customer && (
                                                <>
                                                    <SelectItem value='store_credit'>Store Credit</SelectItem>
                                                    <SelectItem value='loyalty_points'>Loyalty Points</SelectItem>
                                                </>
                                            )}
                                        </SelectContent>
                                    </Select>

                                    <Input
                                        type='number'
                                        step='0.01'
                                        min='0'
                                        placeholder='Amount'
                                        value={payment.amount}
                                        onChange={(e) => updatePayment(index, 'amount', e.target.value)}
                                        className='h-9'
                                    />

                                    {payments.length > 1 && (
                                        <Button
                                            type='button'
                                            variant='ghost'
                                            size='sm'
                                            onClick={() => removePaymentRow(index)}
                                            className='h-9 px-2'
                                        >
                                            <Trash2 className='h-4 w-4' />
                                        </Button>
                                    )}
                                </div>

                                {['card', 'ewallet', 'store_credit'].includes(payment.method) && (
                                    <Input
                                        type='text'
                                        placeholder='Reference'
                                        value={payment.reference}
                                        onChange={(e) => updatePayment(index, 'reference', e.target.value)}
                                        className='h-9 w-full'
                                    />
                                )}
                            </div>
                        ))}

                        {/* Remaining Amount Display */}
                        {remainingAmount > 0.01 && (
                            <div className='text-sm text-muted-foreground text-right'>
                                Remaining: ${remainingAmount.toFixed(2)}
                            </div>
                        )}

                        {/* Change Display for Cash */}
                        {cashPayment && cashAmount >= total && (
                            <div className='bg-green-50 dark:bg-green-950 text-green-900 dark:text-green-100 p-3 rounded-lg'>
                                <div className='flex justify-between text-lg font-bold'>
                                    <span>Change</span>
                                    <span>${Math.max(0, change).toFixed(2)}</span>
                                </div>
                            </div>
                        )}
                    </div>

                    <DialogFooter className='gap-2'>
                        <Button
                            type='button'
                            variant='outline'
                            onClick={() => onOpenChange(false)}
                            disabled={isProcessing}
                        >
                            Cancel
                        </Button>
                        <Button type='submit' disabled={isProcessing || totalPayments < total - 0.01} className='flex-1'>
                            {isProcessing ? 'Processing...' : `Complete Sale - $${Number(total).toFixed(2)}`}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    )
}
