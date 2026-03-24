import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { ProductsToolbar } from './products-toolbar'
import { getProductsColumns } from './products-columns'
import { useProducts } from './products-provider'

export function ProductsTable({ data, categories, filters, onFilterChange }) {
    const { setOpen, setCurrentRow } = useProducts()

    const handleEdit = (product) => {
        setCurrentRow(product)
        setOpen('edit')
    }

    const handleAdjustStock = (product) => {
        setCurrentRow(product)
        setOpen('adjust-stock')
    }

    const handleDelete = (product) => {
        setCurrentRow(product)
        setOpen('delete')
    }

    const columns = useMemo(() => getProductsColumns(handleEdit, handleAdjustStock, handleDelete), [])

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => (
                <ProductsToolbar
                    table={table}
                    categories={categories}
                    filters={filters}
                    onFilterChange={onFilterChange}
                />
            )}
        />
    )
}
