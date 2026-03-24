import { ScrollArea } from '@/components/ui/scroll-area'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { ShoppingCartIcon, PauseCircle } from 'lucide-react'
import { CartItem } from './cart-item'
import { useCartStore } from '@/stores/cart-store'

export function CartPanel({ onCheckout, onHoldTransaction }) {
    const {
        items,
        subtotal,
        taxAmount,
        discountAmount,
        total,
        itemCount,
        updateQuantity,
        removeItem,
        updateDiscount,
        clearCart,
    } = useCartStore()

    return (
        <Card className="h-full flex flex-col">
            <CardHeader className="border-b">
                <CardTitle className="flex items-center gap-2">
                    <ShoppingCartIcon className="size-5" />
                    Cart
                    {itemCount > 0 && (
                        <span className="ml-auto text-sm font-normal text-muted-foreground">
                            {itemCount} {itemCount === 1 ? 'item' : 'items'}
                        </span>
                    )}
                </CardTitle>
            </CardHeader>

            <CardContent className="flex-1 flex flex-col p-0">
                <ScrollArea className="flex-1 p-4">
                    {items.length === 0 ? (
                        <div className="flex h-40 items-center justify-center text-muted-foreground">
                            <p>Cart is empty</p>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {items.map((item) => (
                                <CartItem
                                    key={item.product.id}
                                    item={item}
                                    onUpdateQuantity={updateQuantity}
                                    onRemove={removeItem}
                                />
                            ))}
                        </div>
                    )}
                </ScrollArea>

                <div className="border-t p-4 space-y-3">
                    <div className="space-y-2">
                        <div className="flex items-center justify-between text-sm">
                            <Label htmlFor="discount">Discount</Label>
                            <div className="flex items-center gap-2">
                                <span className="text-muted-foreground">$</span>
                                <Input
                                    id="discount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={discountAmount || ''}
                                    onChange={(e) => updateDiscount(Number(e.target.value) || 0)}
                                    className="w-24 h-8"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="space-y-1 text-sm">
                        <div className="flex justify-between">
                            <span className="text-muted-foreground">Subtotal</span>
                            <span>${Number(subtotal).toFixed(2)}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-muted-foreground">Tax (10%)</span>
                            <span>${Number(taxAmount).toFixed(2)}</span>
                        </div>
                        {discountAmount > 0 && (
                            <div className="flex justify-between text-green-600">
                                <span>Discount</span>
                                <span>-${Number(discountAmount).toFixed(2)}</span>
                            </div>
                        )}
                        <div className="flex justify-between text-lg font-bold pt-2 border-t">
                            <span>Total</span>
                            <span>${Number(total).toFixed(2)}</span>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2 pt-2">
                        <Button
                            variant="outline"
                            onClick={onHoldTransaction}
                            disabled={items.length === 0}
                            className="gap-2"
                        >
                            <PauseCircle className="size-4" />
                            Hold
                        </Button>
                        <Button
                            onClick={onCheckout}
                            disabled={items.length === 0}
                            size="lg"
                            className="font-bold"
                        >
                            Checkout
                        </Button>
                    </div>

                    {items.length > 0 && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={clearCart}
                            className="w-full text-destructive hover:text-destructive"
                        >
                            Clear Cart
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    )
}
