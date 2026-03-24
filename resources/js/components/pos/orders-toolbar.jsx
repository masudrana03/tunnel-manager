import { FileDown, X } from 'lucide-react'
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
import { router } from '@inertiajs/react'

const statusOptions = [
    { label: 'Pending', value: 'pending' },
    { label: 'Completed', value: 'completed' },
    { label: 'Voided', value: 'voided' },
    { label: 'Held', value: 'held' },
    { label: 'Refunded', value: 'refunded' },
]

export function OrdersToolbar({ table, filters, onFilterChange }) {
    const isFiltered = Object.values(filters).some((v) => v !== null && v !== undefined && v !== '')

    const handleExport = () => {
        const params = new URLSearchParams()
        Object.entries(filters).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                params.append(key, String(value))
            }
        })
        window.location.href = `/pos/orders/export?${params.toString()}`
    }

    return (
        <div className='flex items-center justify-between'>
            <div className='flex flex-1 items-center space-x-2'>
                <Input
                    placeholder='Search orders...'
                    value={filters.search ?? ''}
                    onChange={(e) => onFilterChange({ ...filters, search: e.target.value || null })}
                    className='h-8 w-[150px] lg:w-[250px]'
                />
                <DataTableFacetedFilter
                    selected={filters.status ? [filters.status] : []}
                    onSelect={(value) => onFilterChange({ ...filters, status: value[0] || null })}
                    title='Status'
                    options={statusOptions}
                />
                <Input
                    type='date'
                    value={filters.date_from ?? ''}
                    onChange={(e) => onFilterChange({ ...filters, date_from: e.target.value || null })}
                    className='h-8 w-[140px]'
                />
                <Input
                    type='date'
                    value={filters.date_to ?? ''}
                    onChange={(e) => onFilterChange({ ...filters, date_to: e.target.value || null })}
                    className='h-8 w-[140px]'
                />
                {isFiltered && (
                    <Button
                        variant='ghost'
                        onClick={() => onFilterChange({ search: null, status: null, date_from: null, date_to: null })}
                        className='h-8 px-2 lg:px-3'
                    >
                        Reset
                        <X className='ml-2 h-4 w-4' />
                    </Button>
                )}
            </div>
            <div className='flex items-center gap-2'>
                <Button variant='outline' size='sm' onClick={handleExport}>
                    <FileDown className='mr-1 h-4 w-4' />
                    Export CSV
                </Button>
                <DataTableViewOptions table={table} />
            </div>
        </div>
    )
}
