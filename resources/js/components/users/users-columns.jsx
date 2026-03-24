import { MoreHorizontal } from 'lucide-react'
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

const statusVariantMap = {
    active: 'default',
    inactive: 'secondary',
    invited: 'outline',
    suspended: 'destructive',
}

export function getUsersColumns(onEdit, onDelete) {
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
            accessorKey: 'firstName',
            header: ({ column }) => <DataTableColumnHeader column={column} title='First Name' />,
            cell: ({ row }) => <span className='font-medium'>{row.getValue('firstName')}</span>,
        },
        {
            accessorKey: 'lastName',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Last Name' />,
        },
        {
            accessorKey: 'username',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Username' />,
            cell: ({ row }) => (
                <span className='text-muted-foreground'>@{row.getValue('username')}</span>
            ),
        },
        {
            accessorKey: 'email',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Email' />,
        },
        {
            accessorKey: 'phoneNumber',
            header: 'Phone',
            enableSorting: false,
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
            accessorKey: 'role',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Role' />,
            cell: ({ row }) => (
                <Badge variant='secondary' className='capitalize'>
                    {row.getValue('role')}
                </Badge>
            ),
            filterFn: (row, id, value) => value.includes(row.getValue(id)),
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const user = row.original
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
                            <DropdownMenuItem onClick={() => onEdit(user)}>Edit user</DropdownMenuItem>
                            <DropdownMenuItem
                                className='text-destructive focus:text-destructive'
                                onClick={() => onDelete(user)}
                            >
                                Delete user
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )
            },
        },
    ]
}
