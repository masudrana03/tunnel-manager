import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { OrdersToolbar } from './orders-toolbar'
import { getOrdersColumns } from './orders-columns'
import { useOrders } from './orders-provider'
import { router } from '@inertiajs/react'

export function OrdersTable({ data, filters, onFilterChange }) {
    const { setCurrentRow, setOpen } = useOrders()

    const handleViewDetails = (order) => {
        router.get(route('pos.orders.show', order.id), {}, {
            onSuccess: (response) => {
                setCurrentRow(response.props.order)
                setOpen('details')
            },
        })
    }

    const columns = useMemo(() => getOrdersColumns(handleViewDetails), [])

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => (
                <OrdersToolbar table={table} filters={filters} onFilterChange={onFilterChange} />
            )}
        />
    )
}
