import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const UsersContext = createContext(null)

export function UsersProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)

    return (
        <UsersContext.Provider value={{ open, setOpen, currentRow, setCurrentRow }}>
            {children}
        </UsersContext.Provider>
    )
}

export function useUsers() {
    const context = useContext(UsersContext)
    if (!context) {
        throw new Error('useUsers must be used within UsersProvider')
    }
    return context
}
