import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { TasksToolbar } from './tasks-toolbar'
import { getTasksColumns } from './tasks-columns'
import { useTasks } from './tasks-provider'

export function TasksTable({ data }) {
    const { setOpen, setCurrentRow } = useTasks()

    const handleEdit = (task) => {
        setCurrentRow(task)
        setOpen('update')
    }

    const handleDelete = (task) => {
        setCurrentRow(task)
        setOpen('delete')
    }

    const columns = useMemo(() => getTasksColumns(handleEdit, handleDelete), [])

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => <TasksToolbar table={table} />}
        />
    )
}
