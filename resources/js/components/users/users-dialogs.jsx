import { useUsers } from './users-provider'
import { UsersActionDialog } from './users-action-dialog'
import { UsersInviteDialog } from './users-invite-dialog'
import { UsersDeleteDialog } from './users-delete-dialog'

export function UsersDialogs() {
    const { open, setOpen, currentRow, setCurrentRow } = useUsers()

    const handleClose = (type) => () => {
        setOpen(type)
        setTimeout(() => setCurrentRow(null), 500)
    }

    return (
        <>
            <UsersActionDialog
                key='user-add'
                open={open === 'add'}
                onOpenChange={() => setOpen('add')}
            />
            <UsersInviteDialog
                key='user-invite'
                open={open === 'invite'}
                onOpenChange={() => setOpen('invite')}
            />
            {currentRow && (
                <>
                    <UsersActionDialog
                        key={`user-edit-${currentRow.id}`}
                        open={open === 'edit'}
                        onOpenChange={handleClose('edit')}
                        currentRow={currentRow}
                    />
                    <UsersDeleteDialog
                        key={`user-delete-${currentRow.id}`}
                        open={open === 'delete'}
                        onOpenChange={handleClose('delete')}
                        currentRow={currentRow}
                    />
                </>
            )}
        </>
    )
}
