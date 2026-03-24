import { useState } from 'react'
import { router } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { ProductsProvider, useProducts } from '@/components/pos/products-provider'
import { ProductsTable } from '@/components/pos/products-table'
import { ProductsDialogs } from '@/components/pos/products-dialogs'
import { CategoriesTable } from '@/components/pos/categories-table'
import { Plus, Upload } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs'
import { usePage } from '@inertiajs/react'

function ProductsPageContent({ products, categories, filters: initialFilters }) {
    const { setOpen, activeTab, setActiveTab } = useProducts()
    const [filters, setFilters] = useState(initialFilters)
    const [csvFile, setCsvFile] = useState(null)

    const { url } = usePage()

    const handleFilterChange = (newFilters) => {
        setFilters(newFilters)
        const params = new URLSearchParams()

        Object.entries(newFilters).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                params.append(key, String(value))
            }
        })

        router.get(`${url.split('?')[0]}?${params.toString()}`, {}, {
            preserveState: true,
            preserveScroll: true,
        })
    }

    const handleBulkImport = () => {
        if (!csvFile) {
            return
        }

        const formData = new FormData()
        formData.append('csv', csvFile)

        router.post(route('pos.products.bulk-import'), formData, {
            onSuccess: (response) => {
                const data = response.props
                if (data.errors?.length > 0) {
                    console.error('Import errors:', data.errors)
                }
                router.reload()
            },
            onError: () => {
                console.error('Import failed')
            },
        })
    }

    return (
        <AppLayout>
            <div className='flex flex-1 flex-col gap-4 p-6 sm:gap-6'>
                <div className='flex flex-wrap items-end justify-between gap-2'>
                    <div>
                        <h2 className='text-2xl font-bold tracking-tight'>Products & Categories</h2>
                        <p className='text-muted-foreground'>
                            Manage your products, inventory, and product categories.
                        </p>
                    </div>
                    <div className='flex gap-2'>
                        {activeTab === 'products' && (
                            <>
                                <Button variant='outline' asChild>
                                    <label htmlFor='csv-upload' className='cursor-pointer'>
                                        <Upload className='mr-1 size-4' />
                                        Import CSV
                                        <input
                                            id='csv-upload'
                                            type='file'
                                            accept='.csv'
                                            className='hidden'
                                            onChange={(e) => {
                                                setCsvFile(e.target.files?.[0] || null)
                                                if (e.target.files?.[0]) {
                                                    setTimeout(handleBulkImport, 100)
                                                }
                                            }}
                                        />
                                    </label>
                                </Button>
                                <Button onClick={() => setOpen('add')}>
                                    <Plus className='mr-1 size-4' />
                                    Add Product
                                </Button>
                            </>
                        )}
                        {activeTab === 'categories' && (
                            <Button onClick={() => setOpen('add-category')}>
                                <Plus className='mr-1 size-4' />
                                Add Category
                            </Button>
                        )}
                    </div>
                </div>

                <Tabs value={activeTab} onValueChange={setActiveTab} className='flex-1'>
                    <TabsList>
                        <TabsTrigger value='products'>Products</TabsTrigger>
                        <TabsTrigger value='categories'>Categories</TabsTrigger>
                    </TabsList>

                    <TabsContent value='products' className='mt-4'>
                        <ProductsTable
                            data={products.data}
                            categories={categories}
                            filters={filters}
                            onFilterChange={handleFilterChange}
                        />
                    </TabsContent>

                    <TabsContent value='categories' className='mt-4'>
                        <CategoriesTable categories={categories} />
                    </TabsContent>
                </Tabs>
            </div>

            <ProductsDialogs categories={categories.data} />
        </AppLayout>
    )
}

export default function ProductsPage(props) {
    return (
        <ProductsProvider>
            <ProductsPageContent {...props} />
        </ProductsProvider>
    )
}
