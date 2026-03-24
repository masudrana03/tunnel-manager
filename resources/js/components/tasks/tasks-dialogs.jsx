import { toast } from 'sonner'
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { TasksMutateDrawer } from './tasks-mutate-drawer'
import { useTasks } from './tasks-provider'

export function TasksDialogs() {
    const { open, setOpen, currentRow, setCurrentRow } = useTasks()

    const handleClose = (type) => () => {
        setOpen(type)
        setTimeout(() => setCurrentRow(null), 500)
    }

    return (
        <>
            <TasksMutateDrawer
                key='task-create'
                open={open === 'create'}
                onOpenChange={() => setOpen('create')}
            />
            {currentRow && (
                <>
                    <TasksMutateDrawer
                        key={`task-update-${currentRow.id}`}
                        open={open === 'update'}
                        onOpenChange={handleClose('update')}
                        currentRow={currentRow}
                    />
                    <AlertDialog
                        open={open === 'delete'}
                        onOpenChange={handleClose('delete')}
                    >
                        <AlertDialogContent>
                            <AlertDialogHeader>
                                <AlertDialogTitle>
                                    Delete task {currentRow.id}?
                                </AlertDialogTitle>
                                <AlertDialogDescription>
                                    You are about to delete task{' '}
                                    <strong>{currentRow.id}</strong>. This action cannot be undone.
                                </AlertDialogDescription>
                            </AlertDialogHeader>
                            <AlertDialogFooter>
                                <AlertDialogCancel>Cancel</AlertDialogCancel>
                                <AlertDialogAction
                                    className='bg-destructive text-white hover:bg-destructive/90'
                                    onClick={() => {
                                        toast.success(`Task ${currentRow.id} deleted.`)
                                        handleClose('delete')()
                                    }}
                                >
                                    Delete
                                </AlertDialogAction>
                            </AlertDialogFooter>
                        </AlertDialogContent>
                    </AlertDialog>
                </>
            )}
        </>
    )
}
