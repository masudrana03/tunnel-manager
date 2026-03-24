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

export function getProductsColumns(onEdit, onAdjustStock, onDelete) {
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
            accessorKey: 'image_path',
            header: '',
            cell: ({ row }) => {
                const imagePath = row.getValue('image_path')
                if (imagePath) {
                    return (
                        <img
                            src={`/storage/${imagePath}`}
                            alt='Product'
                            className='h-10 w-10 rounded-md object-cover'
                        />
                    )
                }
                return (
                    <div className='flex h-10 w-10 items-center justify-center rounded-md bg-muted'>
                        <span className='text-xs text-muted-foreground'>No img</span>
                    </div>
                )
            },
            enableSorting: false,
        },
        {
            accessorKey: 'name',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Name' />,
            cell: ({ row }) => <span className='font-medium'>{row.getValue('name')}</span>,
        },
        {
            accessorKey: 'sku',
            header: ({ column }) => <DataTableColumnHeader column={column} title='SKU' />,
            cell: ({ row }) => (
                <span className='font-mono text-sm text-muted-foreground'>{row.getValue('sku')}</span>
            ),
        },
        {
            accessorKey: 'category',
            header: 'Category',
            cell: ({ row }) => {
                const category = row.original.category
                if (!category) {
                    return <span className='text-muted-foreground'>None</span>
                }
                return (
                    <Badge
                        variant='outline'
                        style={{
                            borderColor: category.color || undefined,
                            color: category.color || undefined,
                        }}
                    >
                        {category.name}
                    </Badge>
                )
            },
        },
        {
            accessorKey: 'price',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Price' />,
            cell: ({ row }) => {
                const price = parseFloat(row.getValue('price'))
                return <span className='font-medium'>${price.toFixed(2)}</span>
            },
        },
        {
            accessorKey: 'stock_quantity',
            header: ({ column }) => <DataTableColumnHeader column={column} title='Stock' />,
            cell: ({ row }) => {
                const stock = row.getValue('stock_quantity')
                const lowStockThreshold = row.getValue('low_stock_threshold')
                const isLowStock = stock <= lowStockThreshold

                return (
                    <div className='flex items-center gap-2'>
                        <span>{stock}</span>
                        {isLowStock && stock > 0 && (
                            <Badge variant='destructive' className='text-xs'>Low</Badge>
                        )}
                        {stock === 0 && (
                            <Badge variant='destructive' className='text-xs'>Out</Badge>
                        )}
                    </div>
                )
            },
        },
        {
            accessorKey: 'is_active',
            header: 'Status',
            cell: ({ row }) => {
                const isActive = row.getValue('is_active')
                return (
                    <Badge variant={isActive ? 'default' : 'secondary'}>
                        {isActive ? 'Active' : 'Inactive'}
                    </Badge>
                )
            },
            filterFn: (row, id, value) => {
                if (value === 'active') return row.getValue(id) === true
                if (value === 'inactive') return row.getValue(id) === false
                return true
            },
        },
        {
            id: 'actions',
            enableHiding: false,
            cell: ({ row }) => {
                const product = row.original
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
                            <DropdownMenuItem onClick={() => onEdit(product)}>Edit product</DropdownMenuItem>
                            <DropdownMenuItem onClick={() => onAdjustStock(product)}>Adjust stock</DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                className='text-destructive focus:text-destructive'
                                onClick={() => onDelete(product)}
                            >
                                Delete product
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )
            },
        },
    ]
}
