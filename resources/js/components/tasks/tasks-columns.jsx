import {
    AlertCircle,
    ArrowDown,
    ArrowRight,
    ArrowUp,
    CheckCircle2,
    Circle,
    CircleDashed,
    MoreHorizontal,
    Timer,
    XCircle,
} from 'lucide-react'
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

const statusIcons = {
    backlog: CircleDashed,
    todo: Circle,
    'in progress': Timer,
    done: CheckCircle2,
    canceled: XCircle,
}

const priorityIcons = {
    low: ArrowDown,
    medium: ArrowRight,
    high: ArrowUp,
}

const labelVariantMap = {
    bug: 'destructive',
    feature: 'default',
    documentation: 'secondary',
}

export function getTasksColumns(onEdit, onDelete) {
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
            accessorKey: 'id',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Task' />,
            cell: ({ row }) => (
                <span className='font-mono text-xs text-muted-foreground'>{row.getValue('id')}</span>
            ),
        },
        {
            accessorKey: 'label',
            header: 'Label',
            cell: ({ row }) => {
                const label = row.getValue('label')
                return (
                    <Badge variant={labelVariantMap[label] ?? 'secondary'} className='capitalize'>
                        {label}
                    </Badge>
                )
            },
            filterFn: (row, id, value) => value.includes(row.getValue(id)),
        },
        {
            accessorKey: 'title',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Title' />,
            cell: ({ row }) => (
                <span className='max-w-[500px] truncate font-medium'>{row.getValue('title')}</span>
            ),
        },
        {
            accessorKey: 'status',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Status' />,
            cell: ({ row }) => {
                const status = row.getValue('status')
                const Icon = statusIcons[status] ?? Circle
                return (
                    <div className='flex items-center gap-2'>
                        <Icon className='h-4 w-4 text-muted-foreground' />
                        <span className='capitalize'>{status}</span>
                    </div>
                )
            },
            filterFn: (row, id, value) => value.includes(row.getValue(id)),
        },
        {
            accessorKey: 'priority',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Priority' />,
            cell: ({ row }) => {
                const priority = row.getValue('priority')
                const Icon = priorityIcons[priority] ?? ArrowRight
                return (
                    <div className='flex items-center gap-2'>
                        <Icon className='h-4 w-4 text-muted-foreground' />
                        <span className='capitalize'>{priority}</span>
                    </div>
                )
            },
            filterFn: (row, id, value) => value.includes(row.getValue(id)),
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const task = row.original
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
                            <DropdownMenuItem onClick={() => onEdit(task)}>Edit task</DropdownMenuItem>
                            <DropdownMenuItem
                                className='text-destructive focus:text-destructive'
                                onClick={() => onDelete(task)}
                            >
                                Delete task
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )
            },
        },
    ]
}
