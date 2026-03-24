import { useState, useMemo } from 'react'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { SearchIcon, XIcon } from 'lucide-react'
import { ProductCard } from './product-card'
import { useCartStore } from '@/stores/cart-store'

export function ProductGrid({ categories, products: initialProducts }) {
    const [searchQuery, setSearchQuery] = useState('')
    const [selectedCategory, setSelectedCategory] = useState('all')
    const [searchResults, setSearchResults] = useState(null)
    const { addItem } = useCartStore()

    const filteredProducts = useMemo(() => {
        if (searchResults !== null) {
            return searchResults
        }

        let products = initialProducts

        if (selectedCategory !== 'all') {
            products = products.filter((p) => p.category_id === Number(selectedCategory))
        }

        if (searchQuery) {
            const query = searchQuery.toLowerCase()
            products = products.filter(
                (p) =>
                    p.name.toLowerCase().includes(query) ||
                    p.sku.toLowerCase().includes(query) ||
                    p.barcode?.toLowerCase().includes(query)
            )
        }

        return products
    }, [initialProducts, selectedCategory, searchQuery, searchResults])

    const handleProductClick = (product) => {
        addItem(product)
    }

    const clearSearch = () => {
        setSearchQuery('')
        setSearchResults(null)
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="flex items-center gap-4">
                <div className="relative flex-1">
                    <SearchIcon className="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground" />
                    <Input
                        type="text"
                        placeholder="Search products by name, SKU, or barcode..."
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                        className="pl-10"
                    />
                    {searchQuery && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-xs"
                            onClick={clearSearch}
                            className="absolute right-2 top-1/2 -translate-y-1/2"
                        >
                            <XIcon className="size-3" />
                        </Button>
                    )}
                </div>
            </div>

            <Tabs value={selectedCategory} onValueChange={setSelectedCategory}>
                <TabsList variant="default">
                    <TabsTrigger value="all">All Products</TabsTrigger>
                    {categories.map((category) => (
                        <TabsTrigger key={category.id} value={String(category.id)}>
                            {category.name}
                        </TabsTrigger>
                    ))}
                </TabsList>
            </Tabs>

            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                {filteredProducts.map((product) => (
                    <ProductCard
                        key={product.id}
                        product={product}
                        onClick={handleProductClick}
                    />
                ))}
            </div>

            {filteredProducts.length === 0 && (
                <div className="flex h-64 items-center justify-center text-muted-foreground">
                    <p>No products found</p>
                </div>
            )}
        </div>
    )
}
