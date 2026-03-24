import { useCustomers } from './customers-provider'
import { CustomersActionDialog } from './customers-action-dialog'
import { CustomersDeleteDialog } from './customers-delete-dialog'
import { CustomerProfileDrawer } from './customer-profile-drawer'
import { router } from '@inertiajs/react'

export function CustomersDialogs() {
    const { open, setOpen, currentRow, setCurrentRow, profileCustomer } = useCustomers()

    const handleClose = (type) => () => {
        setOpen(type)
        setTimeout(() => setCurrentRow(null), 500)
    }

    const handleProfileClose = () => {
        setOpen('profile')
        setTimeout(() => {
            router.visit(route('pos.customers.index'))
        }, 300)
    }

    return (
        <>
            <CustomersActionDialog
                key='customer-add'
                open={open === 'add'}
                onOpenChange={() => setOpen('add')}
            />
            {currentRow && (
                <>
                    <CustomersActionDialog
                        key={`customer-edit-${currentRow.id}`}
                        open={open === 'edit'}
                        onOpenChange={handleClose('edit')}
                        currentRow={currentRow}
                    />
                    <CustomersDeleteDialog
                        key={`customer-delete-${currentRow.id}`}
                        open={open === 'delete'}
                        onOpenChange={handleClose('delete')}
                        currentRow={currentRow}
                    />
                </>
            )}
            <CustomerProfileDrawer
                key={`customer-profile-${profileCustomer?.id}`}
                open={open === 'profile'}
                onOpenChange={handleProfileClose}
                customer={profileCustomer}
            />
        </>
    )
}
