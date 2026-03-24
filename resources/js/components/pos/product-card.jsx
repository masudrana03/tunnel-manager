import { PackageIcon } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
import { cn } from '@/lib/utils'

export function ProductCard({ product, onClick, disabled = false }) {
    const isLowStock = product.stock_quantity <= product.low_stock_threshold
    const isOutOfStock = product.stock_quantity === 0

    return (
        <Card
            className={cn(
                "cursor-pointer transition-all hover:shadow-md",
                isOutOfStock && "opacity-50",
                disabled && "cursor-not-allowed opacity-50",
            )}
            onClick={() => !disabled && !isOutOfStock && onClick(product)}
        >
            <CardContent className="p-4">
                <div className="flex aspect-square items-center justify-center rounded-lg bg-muted mb-3">
                    {product.image_path ? (
                        <img
                            src={product.image_path}
                            alt={product.name}
                            className="size-full object-cover rounded-lg"
                        />
                    ) : (
                        <PackageIcon className="size-8 text-muted-foreground" />
                    )}
                </div>

                <h3 className="font-medium truncate mb-1">{product.name}</h3>

                <div className="flex items-center justify-between">
                    <p className="text-lg font-bold">
                        ${Number(product.price).toFixed(2)}
                    </p>

                    <Badge
                        variant={isOutOfStock ? "destructive" : isLowStock ? "outline" : "secondary"}
                        className="text-xs"
                    >
                        {isOutOfStock
                            ? "Out of Stock"
                            : `${product.stock_quantity} in stock`}
                    </Badge>
                </div>

                {product.category && (
                    <p className="text-xs text-muted-foreground mt-1">
                        {product.category.name}
                    </p>
                )}
            </CardContent>
        </Card>
    )
}
