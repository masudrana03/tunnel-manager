import { MoreHorizontal } from 'lucide-react'
import { Link } from '@inertiajs/react'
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
import { StatusBadge } from './status-badge'
import { StartStopButton } from './start-stop-button'

export function getProjectsColumns({ sessions, loading, onStart, onStop, onDelete }) {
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
            cell: ({ row }) => (
                <span className='font-medium'>{row.getValue('name')}</span>
            ),
        },
        {
            accessorKey: 'hostname',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Hostname' />,
            cell: ({ row }) => (
                <span className='text-muted-foreground text-sm'>{row.getValue('hostname')}</span>
            ),
        },
        {
            accessorKey: 'local_port',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Port' />,
            cell: ({ row }) => (
                <span className='font-mono text-sm'>{row.getValue('local_port')}</span>
            ),
        },
        {
            id: 'status',
            accessorFn: (row) => row.active_session?.status ?? 'stopped',
            header: 'Status',
            cell: ({ row }) => {
                const project = row.original
                const status = sessions[project.id]?.status ?? 'stopped'
                return <StatusBadge status={status} />
            },
            filterFn: (row, id, filterValues) => filterValues.includes(row.getValue(id)),
        },
        {
            id: 'actions_control',
            header: '',
            cell: ({ row }) => {
                const project = row.original
                const status = sessions[project.id]?.status ?? 'stopped'
                const isLoading = !!loading[project.id]
                return (
                    <StartStopButton
                        project={project}
                        status={status}
                        loading={isLoading}
                        onStart={onStart}
                        onStop={onStop}
                    />
                )
            },
            enableSorting: false,
            enableHiding: false,
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const project = row.original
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
                            <DropdownMenuItem asChild>
                                <Link href={route('projects.edit', project.id)}>
                                    Edit project
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                className='text-destructive focus:text-destructive'
                                onClick={() => onDelete(project)}
                            >
                                Delete project
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )
            },
        },
    ]
}
