import { useState } from 'react'
import { router } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { CustomersProvider, useCustomers } from '@/components/pos/customers-provider'
import { CustomersTable } from '@/components/pos/customers-table'
import { CustomersDialogs } from '@/components/pos/customers-dialogs'
import { Plus } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { usePage } from '@inertiajs/react'

function CustomersPageContent({ customers, filters: initialFilters }) {
    const { setOpen } = useCustomers()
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
                        <h2 className='text-2xl font-bold tracking-tight'>Customers</h2>
                        <p className='text-muted-foreground'>
                            Manage your customers and their information.
                        </p>
                    </div>
                    <Button onClick={() => setOpen('add')}>
                        <Plus className='mr-1 size-4' />
                        Add Customer
                    </Button>
                </div>

                <CustomersTable
                    data={customers.data}
                    filters={filters}
                    onFilterChange={handleFilterChange}
                />
            </div>

            <CustomersDialogs />
        </AppLayout>
    )
}

export default function CustomersPage(props) {
    return (
        <CustomersProvider>
            <CustomersPageContent {...props} />
        </CustomersProvider>
    )
}
