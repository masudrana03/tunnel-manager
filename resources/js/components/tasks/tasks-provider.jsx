import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const TasksContext = createContext(null)

export function TasksProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)

    return (
        <TasksContext.Provider value={{ open, setOpen, currentRow, setCurrentRow }}>
            {children}
        </TasksContext.Provider>
    )
}

export function useTasks() {
    const context = useContext(TasksContext)
    if (!context) {
        throw new Error('useTasks must be used within TasksProvider')
    }
    return context
}
