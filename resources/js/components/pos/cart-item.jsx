import { MinusIcon, PlusIcon, Trash2Icon } from 'lucide-react'
import { Button } from '@/components/ui/button'

export function CartItem({ item, onUpdateQuantity, onRemove }) {
    return (
        <div className="flex items-center gap-3 rounded-lg border bg-card p-3">
            <div className="flex-1 min-w-0">
                <p className="font-medium truncate">{item.product.name}</p>
                <p className="text-sm text-muted-foreground">
                    ${Number(item.unit_price).toFixed(2)} each
                </p>
            </div>

            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon-xs"
                    onClick={() => onUpdateQuantity(item.product.id, item.quantity - 1)}
                >
                    <MinusIcon className="size-3" />
                </Button>

                <span className="w-8 text-center text-sm font-medium">
                    {item.quantity}
                </span>

                <Button
                    type="button"
                    variant="outline"
                    size="icon-xs"
                    onClick={() => onUpdateQuantity(item.product.id, item.quantity + 1)}
                >
                    <PlusIcon className="size-3" />
                </Button>
            </div>

            <div className="w-20 text-right">
                <p className="font-medium">
                    ${Number(item.line_total).toFixed(2)}
                </p>
            </div>

            <Button
                type="button"
                variant="ghost"
                size="icon-xs"
                onClick={() => onRemove(item.product.id)}
                className="text-destructive hover:text-destructive"
            >
                <Trash2Icon className="size-3" />
            </Button>
        </div>
    )
}
