import { X } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { DataTableFacetedFilter } from '@/components/data-table/data-table-faceted-filter'
import { DataTableViewOptions } from '@/components/data-table/data-table-view-options'

const statusOptions = [
    { label: 'Active', value: 'active' },
    { label: 'Inactive', value: 'inactive' },
]

export function ProductsToolbar({ table, categories, filters, onFilterChange }) {
    const isFiltered = Object.values(filters).some((v) => v !== null && v !== undefined && v !== '')

    const handleSearchChange = (value) => {
        onFilterChange({ ...filters, search: value || null })
    }

    const handleCategoryChange = (value) => {
        onFilterChange({ ...filters, category_id: value === 'all' ? null : value })
    }

    const handleStatusChange = (value) => {
        onFilterChange({ ...filters, status: value || null })
    }

    const handleLowStockToggle = () => {
        onFilterChange({ ...filters, low_stock: filters.low_stock ? null : true })
    }

    const handleReset = () => {
        onFilterChange({ search: null, category_id: null, status: null, low_stock: null })
    }

    return (
        <div className='flex items-center justify-between'>
            <div className='flex flex-1 items-center space-x-2'>
                <Input
                    placeholder='Search products...'
                    value={filters.search ?? ''}
                    onChange={(e) => handleSearchChange(e.target.value)}
                    className='h-8 w-[150px] lg:w-[250px]'
                />
                <Select
                    value={filters.category_id ?? 'all'}
                    onValueChange={handleCategoryChange}
                >
                    <SelectTrigger className='h-8 w-[150px]'>
                        <SelectValue placeholder='Category' />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value='all'>All Categories</SelectItem>
                        {categories.map((cat) => (
                            <SelectItem key={cat.id} value={String(cat.id)}>
                                {cat.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <DataTableFacetedFilter
                    column={table.getColumn('is_active')}
                    title='Status'
                    options={statusOptions}
                    onSelect={handleStatusChange}
                    selected={filters.status ? [filters.status] : []}
                />
                <Button
                    variant={filters.low_stock ? 'default' : 'outline'}
                    size='sm'
                    onClick={handleLowStockToggle}
                    className='h-8'
                >
                    Low Stock
                </Button>
                {isFiltered && (
                    <Button
                        variant='ghost'
                        onClick={handleReset}
                        className='h-8 px-2 lg:px-3'
                    >
                        Reset
                        <X className='ml-2 h-4 w-4' />
                    </Button>
                )}
            </div>
            <DataTableViewOptions table={table} />
        </div>
    )
}
