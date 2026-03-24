import { X } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { DataTableViewOptions } from '@/components/data-table/data-table-view-options'

export function CustomersToolbar({ table, filters, onFilterChange }) {
    const isFiltered = filters.search

    return (
        <div className='flex items-center justify-between'>
            <div className='flex flex-1 items-center space-x-2'>
                <Input
                    placeholder='Search customers...'
                    value={filters.search ?? ''}
                    onChange={(e) => onFilterChange({ ...filters, search: e.target.value || null })}
                    className='h-8 w-[150px] lg:w-[250px]'
                />
                {isFiltered && (
                    <Button
                        variant='ghost'
                        onClick={() => onFilterChange({ search: null })}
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
