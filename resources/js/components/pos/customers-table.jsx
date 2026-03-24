import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { CustomersToolbar } from './customers-toolbar'
import { getCustomersColumns } from './customers-columns'
import { useCustomers } from './customers-provider'

export function CustomersTable({ data, filters, onFilterChange }) {
    const { setOpen, setCurrentRow, setProfileCustomer } = useCustomers()

    const handleEdit = (customer) => {
        setCurrentRow(customer)
        setOpen('edit')
    }

    const handleViewProfile = (customer) => {
        setProfileCustomer(customer)
        setOpen('profile')
    }

    const handleDelete = (customer) => {
        setCurrentRow(customer)
        setOpen('delete')
    }

    const columns = useMemo(() => getCustomersColumns(handleEdit, handleViewProfile, handleDelete), [])

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => (
                <CustomersToolbar table={table} filters={filters} onFilterChange={onFilterChange} />
            )}
        />
    )
}
