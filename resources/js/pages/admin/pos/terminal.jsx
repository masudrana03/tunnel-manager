import { useState } from 'react'
import AppLayout from '@/layouts/app-layout'
import { ProductGrid } from '@/components/pos/product-grid'
import { CartPanel } from '@/components/pos/cart-panel'
import { CheckoutDialog } from '@/components/pos/checkout-dialog'
import { HeldTransactionsDrawer } from '@/components/pos/held-transactions-drawer'
import { CustomerSearch } from '@/components/pos/customer-search'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { UserIcon, ClockIcon } from 'lucide-react'
import { useCartStore } from '@/stores/cart-store'
import { router } from '@inertiajs/react'
import { toast } from 'sonner'

export default function TerminalPage({ categories, products, heldOrders, recentTransactions }) {
    const [checkoutOpen, setCheckoutOpen] = useState(false)
    const [heldDrawerOpen, setHeldDrawerOpen] = useState(false)
    const [customerSearchOpen, setCustomerSearchOpen] = useState(false)

    const { items, note, setNote, clearCart } = useCartStore()

    const handleHoldTransaction = async () => {
        if (items.length === 0) {
            toast.error('Cart is empty')
            return
        }

        try {
            await router.post(
                route('pos.orders.hold'),
                {
                    items: items.map((item) => ({
                        product_id: item.product.id,
                        quantity: item.quantity,
                        unit_price: item.unit_price,
                    })),
                    customer_id: useCartStore.getState().customer?.id || null,
                    notes: note,
                },
                {
                    onSuccess: () => {
                        toast.success('Transaction held successfully')
                        clearCart()
                        router.reload({ only: ['heldOrders'] })
                    },
                    onError: () => {
                        toast.error('Failed to hold transaction')
                    },
                }
            )
        } catch (error) {
            toast.error('Failed to hold transaction')
        }
    }

    return (
        <AppLayout>
            <div className="flex flex-1 flex-col gap-4 p-6 sm:gap-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="text-2xl font-bold tracking-tight">POS Terminal</h2>
                        <p className="text-muted-foreground">
                            Process sales and manage transactions
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setHeldDrawerOpen(true)}
                            className="gap-2"
                        >
                            <ClockIcon className="size-4" />
                            Held ({heldOrders.length})
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-2">
                        <ProductGrid categories={categories} products={products} />
                    </div>

                    <div className="lg:col-span-1">
                        <Card className="h-full flex flex-col">
                            <CardHeader className="border-b">
                                <CardTitle className="flex items-center gap-2">
                                    <UserIcon className="size-5" />
                                    Customer
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-4 space-y-4">
                                <CustomerSearch
                                    open={customerSearchOpen}
                                    onOpenChange={setCustomerSearchOpen}
                                />

                                <div className="space-y-2">
                                    <label className="text-sm font-medium">Notes</label>
                                    <textarea
                                        value={note}
                                        onChange={(e) => setNote(e.target.value)}
                                        placeholder="Add order notes..."
                                        className="w-full min-h-20 rounded-md border bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                            </CardContent>
                        </Card>

                        <div className="mt-4">
                            <CartPanel
                                onCheckout={() => setCheckoutOpen(true)}
                                onHoldTransaction={handleHoldTransaction}
                            />
                        </div>

                        {recentTransactions.length > 0 && (
                            <Card className="mt-4">
                                <CardHeader className="border-b py-3">
                                    <CardTitle className="text-sm">Recent Transactions</CardTitle>
                                </CardHeader>
                                <CardContent className="p-0">
                                    <div className="divide-y max-h-48 overflow-y-auto">
                                        {recentTransactions.map((txn) => (
                                            <div
                                                key={txn.id}
                                                className="p-3 text-sm flex items-center justify-between hover:bg-accent"
                                            >
                                                <div>
                                                    <p className="font-medium">{txn.order_number}</p>
                                                    <p className="text-muted-foreground text-xs">
                                                        {txn.customer_name}
                                                    </p>
                                                </div>
                                                <div className="text-right">
                                                    <p className="font-medium">${Number(txn.total).toFixed(2)}</p>
                                                    <p className="text-muted-foreground text-xs">
                                                        {txn.completed_at}
                                                    </p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>

            <CheckoutDialog open={checkoutOpen} onOpenChange={setCheckoutOpen} />
            <HeldTransactionsDrawer
                open={heldDrawerOpen}
                onOpenChange={setHeldDrawerOpen}
                heldOrders={heldOrders}
            />
        </AppLayout>
    )
}
