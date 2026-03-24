import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const ProjectsContext = createContext(null)

export function ProjectsProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)

    return (
        <ProjectsContext.Provider value={{ open, setOpen, currentRow, setCurrentRow }}>
            {children}
        </ProjectsContext.Provider>
    )
}

export function useProjects() {
    const context = useContext(ProjectsContext)
    if (!context) {
        throw new Error('useProjects must be used within ProjectsProvider')
    }
    return context
}
