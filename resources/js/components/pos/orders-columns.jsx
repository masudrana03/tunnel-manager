import { Eye } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header'

const statusVariantMap = {
    pending: 'secondary',
    completed: 'default',
    voided: 'destructive',
    held: 'outline',
    refunded: 'destructive',
}

export function getOrdersColumns(onViewDetails) {
    return [
        {
            id: 'select',
            header: ({ table }) => (
                <Checkbox
                    checked={
                        table.getIsAllPageRowsSelected() ||
                        (table.getIsSomePageRowsSelected() && 'indeterminate')
                    }
                    onCheckedChange={(value) => table.toggleAllPageRowsSelected(!!value)}
                    aria-label='Select all'
                />
            ),
            cell: ({ row }) => (
                <Checkbox
                    checked={row.getIsSelected()}
                    onCheckedChange={(value) => row.toggleSelected(!!value)}
                    aria-label='Select row'
                />
            ),
            enableSorting: false,
            enableHiding: false,
        },
        {
            accessorKey: 'order_number',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Order #' />,
            cell: ({ row }) => {
                const orderNumber = row.getValue('order_number')
                return (
                    <button
                        onClick={() => onViewDetails(row.original)}
                        className='font-mono text-sm text-primary hover:underline'
                    >
                        {orderNumber}
                    </button>
                )
            },
        },
        {
            accessorKey: 'customer',
            header: 'Customer',
            cell: ({ row }) => {
                const customer = row.original.customer
                return <span>{customer?.name || 'Walk-in'}</span>
            },
        },
        {
            accessorKey: 'cashier',
            header: 'Cashier',
            cell: ({ row }) => {
                const cashier = row.original.cashier
                return <span className='text-muted-foreground'>{cashier?.name || 'Unknown'}</span>
            },
        },
        {
            accessorKey: 'status',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Status' />,
            cell: ({ row }) => {
                const status = row.getValue('status')
                return (
                    <Badge variant={statusVariantMap[status] ?? 'secondary'} className='capitalize'>
                        {status}
                    </Badge>
                )
            },
            filterFn: (row, id, value) => value.includes(row.getValue(id)),
        },
        {
            accessorKey: 'items_count',
            header: 'Items',
            cell: ({ row }) => {
                const count = row.getValue('items_count') || 0
                return <span className='text-muted-foreground'>{count}</span>
            },
        },
        {
            accessorKey: 'total',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Total' />,
            cell: ({ row }) => {
                const total = parseFloat(row.getValue('total'))
                return <span className='font-medium'>${total.toFixed(2)}</span>
            },
        },
        {
            accessorKey: 'created_at',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Date' />,
            cell: ({ row }) => {
                const date = row.getValue('created_at')
                return <span className='text-muted-foreground'>{new Date(date).toLocaleDateString()}</span>
            },
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const order = row.original
                return (
                    <Button
                        variant='ghost'
                        size='sm'
                        onClick={() => onViewDetails(order)}
                        className='h-8 w-8 p-0'
                    >
                        <Eye className='h-4 w-4' />
                        <span className='sr-only'>View details</span>
                    </Button>
                )
            },
        },
    ]
}
