import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const ProductsContext = createContext(null)

export function ProductsProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)
    const [activeTab, setActiveTab] = useState('products')

    return (
        <ProductsContext.Provider value={{ open, setOpen, currentRow, setCurrentRow, activeTab, setActiveTab }}>
            {children}
        </ProductsContext.Provider>
    )
}

export function useProducts() {
    const context = useContext(ProductsContext)
    if (!context) {
        throw new Error('useProducts must be used within ProductsProvider')
    }
    return context
}
