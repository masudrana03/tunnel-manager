import { useMemo } from 'react'
import { DataTable } from '@/components/data-table/data-table'
import { ProjectsToolbar } from './projects-toolbar'
import { getProjectsColumns } from './projects-columns'
import { useProjects } from './projects-provider'

export function ProjectsTable({ data, sessions, loading, onStart, onStop }) {
    const { setOpen, setCurrentRow } = useProjects()

    const handleDelete = (project) => {
        setCurrentRow(project)
        setOpen('delete')
    }

    const columns = useMemo(
        () => getProjectsColumns({ sessions, loading, onStart, onStop, onDelete: handleDelete }),
        [sessions, loading, onStart, onStop]
    )

    return (
        <DataTable
            columns={columns}
            data={data}
            toolbar={(table) => <ProjectsToolbar table={table} />}
        />
    )
}
