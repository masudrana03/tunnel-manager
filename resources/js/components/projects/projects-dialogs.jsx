import { useProjects } from './projects-provider'
import { ProjectsDeleteDialog } from './projects-delete-dialog'

export function ProjectsDialogs() {
    const { open, setOpen, currentRow, setCurrentRow } = useProjects()

    const handleClose = (type) => () => {
        setOpen(type)
        setTimeout(() => setCurrentRow(null), 500)
    }

    return (
        <>
            {currentRow && (
                <ProjectsDeleteDialog
                    key={`project-delete-${currentRow.id}`}
                    open={open === 'delete'}
                    onOpenChange={handleClose('delete')}
                    currentRow={currentRow}
                />
            )}
        </>
    )
}
