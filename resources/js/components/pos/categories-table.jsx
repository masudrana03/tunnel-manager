import { MoreHorizontal, Pencil, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Badge } from '@/components/ui/badge'
import { useProducts } from './products-provider'

export function CategoriesTable({ categories }) {
    const { setOpen, setCurrentRow } = useProducts()

    const handleEdit = (category) => {
        setCurrentRow(category)
        setOpen('edit-category')
    }

    const handleDelete = (category) => {
        setCurrentRow(category)
        setOpen('delete-category')
    }

    return (
        <div className='rounded-md border'>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className='w-[50px]'>Color</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Description</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Sort Order</TableHead>
                        <TableHead className='w-[70px]'>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {categories.length === 0 ? (
                        <TableRow>
                            <TableCell colSpan={6} className='h-24 text-center'>
                                No categories found.
                            </TableCell>
                        </TableRow>
                    ) : (
                        categories.map((category) => (
                            <TableRow key={category.id}>
                                <TableCell>
                                    {category.color ? (
                                        <div
                                            className='h-6 w-6 rounded-md border'
                                            style={{ backgroundColor: category.color }}
                                        />
                                    ) : (
                                        <div className='h-6 w-6 rounded-md border border-dashed' />
                                    )}
                                </TableCell>
                                <TableCell className='font-medium'>{category.name}</TableCell>
                                <TableCell className='max-w-xs truncate text-muted-foreground'>
                                    {category.description || '-'}
                                </TableCell>
                                <TableCell>
                                    <Badge variant={category.is_active ? 'default' : 'secondary'}>
                                        {category.is_active ? 'Active' : 'Inactive'}
                                    </Badge>
                                </TableCell>
                                <TableCell>{category.sort_order ?? 0}</TableCell>
                                <TableCell>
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
                                            <DropdownMenuItem onClick={() => handleEdit(category)}>
                                                <Pencil className='mr-2 h-4 w-4' />
                                                Edit
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                className='text-destructive focus:text-destructive'
                                                onClick={() => handleDelete(category)}
                                            >
                                                <Trash2 className='mr-2 h-4 w-4' />
                                                Delete
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </TableCell>
                            </TableRow>
                        ))
                    )}
                </TableBody>
            </Table>
        </div>
    )
}
