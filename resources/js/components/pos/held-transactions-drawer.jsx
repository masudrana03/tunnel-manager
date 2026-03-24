import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import { Button } from '@/components/ui/button'
import { ScrollArea } from '@/components/ui/scroll-area'
import { ClockIcon } from 'lucide-react'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { useCartStore } from '@/stores/cart-store'

export function HeldTransactionsDrawer({ open, onOpenChange, heldOrders }) {
    const { addItem, clearCart, setCustomer, setNote } = useCartStore()

    const handleResumeOrder = async (order) => {
        try {
            const response = await router.post(route('pos.orders.resume'), {
                order_id: order.id,
            }, {
                preserveState: true,
                preserveScroll: true,
                onSuccess: (page) => {
                    const data = page.props.order
                    clearCart()
                    data.items.forEach((item) => {
                        addItem(item.product, item.quantity)
                    })
                    if (data.customer) {
                        setCustomer(data.customer)
                    }
                    if (data.notes) {
                        setNote(data.notes)
                    }
                    toast.success('Order resumed successfully')
                    onOpenChange(false)
                },
                onError: () => {
                    toast.error('Failed to resume order')
                },
            })
        } catch (error) {
            toast.error('Failed to resume order')
        }
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent side="right" className="w-full sm:max-w-md">
                <SheetHeader>
                    <SheetTitle className="flex items-center gap-2">
                        <ClockIcon className="size-5" />
                        Held Transactions
                    </SheetTitle>
                </SheetHeader>

                <ScrollArea className="h-[calc(100vh-120px)] mt-4">
                    {heldOrders.length === 0 ? (
                        <div className="flex h-40 items-center justify-center text-muted-foreground">
                            <p>No held transactions</p>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {heldOrders.map((order) => (
                                <div
                                    key={order.id}
                                    className="rounded-lg border bg-card p-4 space-y-2"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="font-medium">{order.order_number}</span>
                                        <span className="text-sm text-muted-foreground">
                                            {new Date(order.created_at).toLocaleTimeString()}
                                        </span>
                                    </div>

                                    {order.customer && (
                                        <p className="text-sm text-muted-foreground">
                                            Customer: {order.customer.name}
                                        </p>
                                    )}

                                    <div className="text-sm">
                                        {order.order_items.length}{' '}
                                        {order.order_items.length === 1 ? 'item' : 'items'}
                                    </div>

                                    <Button
                                        onClick={() => handleResumeOrder(order)}
                                        className="w-full"
                                        size="sm"
                                    >
                                        Resume
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </ScrollArea>
            </SheetContent>
        </Sheet>
    )
}
