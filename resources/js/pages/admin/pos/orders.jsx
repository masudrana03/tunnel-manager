import { useState } from 'react'
import { router } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { OrdersProvider, useOrders } from '@/components/pos/orders-provider'
import { OrdersTable } from '@/components/pos/orders-table'
import { OrdersDialogs } from '@/components/pos/orders-dialogs'
import { usePage } from '@inertiajs/react'

function OrdersPageContent({ orders, filters: initialFilters }) {
    const [filters, setFilters] = useState(initialFilters)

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

    return (
        <AppLayout>
            <div className='flex flex-1 flex-col gap-4 p-6 sm:gap-6'>
                <div className='flex flex-wrap items-end justify-between gap-2'>
                    <div>
                        <h2 className='text-2xl font-bold tracking-tight'>Orders</h2>
                        <p className='text-muted-foreground'>
                            View and manage all orders.
                        </p>
                    </div>
                </div>

                <OrdersTable
                    data={orders.data}
                    filters={filters}
                    onFilterChange={handleFilterChange}
                />
            </div>

            <OrdersDialogs />
        </AppLayout>
    )
}

export default function OrdersPage(props) {
    return (
        <OrdersProvider>
            <OrdersPageContent {...props} />
        </OrdersProvider>
    )
}
