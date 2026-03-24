import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const CustomersContext = createContext(null)

export function CustomersProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)
    const [profileCustomer, setProfileCustomer] = useState(null)

    return (
        <CustomersContext.Provider value={{ open, setOpen, currentRow, setCurrentRow, profileCustomer, setProfileCustomer }}>
            {children}
        </CustomersContext.Provider>
    )
}

export function useCustomers() {
    const context = useContext(CustomersContext)
    if (!context) {
        throw new Error('useCustomers must be used within CustomersProvider')
    }
    return context
}
