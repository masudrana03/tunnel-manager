import { MoreHorizontal, Star, Wallet } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { DataTableColumnHeader } from '@/components/data-table/data-table-column-header'

export function getCustomersColumns(onEdit, onViewProfile, onDelete) {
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
            accessorKey: 'name',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Name' />,
            cell: ({ row }) => <span className='font-medium'>{row.getValue('name')}</span>,
        },
        {
            accessorKey: 'email',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Email' />,
            cell: ({ row }) => {
                const email = row.getValue('email')
                return <span className='text-muted-foreground'>{email || '-'}</span>
            },
        },
        {
            accessorKey: 'phone',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Phone' />,
            cell: ({ row }) => {
                const phone = row.getValue('phone')
                return <span>{phone || '-'}</span>
            },
        },
        {
            accessorKey: 'loyalty_points',
            header: 'Loyalty Points',
            cell: ({ row }) => {
                const points = row.getValue('loyalty_points') || 0
                return (
                    <div className='flex items-center gap-1'>
                        <Star className='h-4 w-4 text-yellow-500' />
                        <span>{points}</span>
                    </div>
                )
            },
        },
        {
            accessorKey: 'store_credit',
            header: 'Store Credit',
            cell: ({ row }) => {
                const credit = parseFloat(row.getValue('store_credit') || 0)
                return (
                    <div className='flex items-center gap-1'>
                        <Wallet className='h-4 w-4 text-green-500' />
                        <span>${credit.toFixed(2)}</span>
                    </div>
                )
            },
        },
        {
            accessorKey: 'orders_count',
            header: 'Orders',
            cell: ({ row }) => {
                const count = row.getValue('orders_count') || 0
                return <Badge variant='secondary'>{count}</Badge>
            },
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const customer = row.original
                return (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant='ghost' className='h-8 w-8 p-0'>
                                <span className='sr-only'>Open menu</span>
                                <MoreHorizontal className='h-4 w-4' />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align='end'>
                            <DropdownMenuLabel>Actions</DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem onClick={() => onEdit(customer)}>Edit customer</DropdownMenuItem>
                            <DropdownMenuItem onClick={() => onViewProfile(customer)}>View profile</DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                className='text-destructive focus:text-destructive'
                                onClick={() => onDelete(customer)}
                            >
                                Delete customer
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )
            },
        },
    ]
}
