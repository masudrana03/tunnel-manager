import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { UsersToolbar } from './users-toolbar'
import { getUsersColumns } from './users-columns'
import { useUsers } from './users-provider'

export function UsersTable({ data }) {
    const { setOpen, setCurrentRow } = useUsers()

    const handleEdit = (user) => {
        setCurrentRow(user)
        setOpen('edit')
    }

    const handleDelete = (user) => {
        setCurrentRow(user)
        setOpen('delete')
    }

    const columns = useMemo(() => getUsersColumns(handleEdit, handleDelete), [])

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => <UsersToolbar table={table} />}
        />
    )
}
