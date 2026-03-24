import { createContext, useContext, useState } from 'react'
import useDialogState from '@/hooks/use-dialog-state'

const OrdersContext = createContext(null)

export function OrdersProvider({ children }) {
    const [open, setOpen] = useDialogState()
    const [currentRow, setCurrentRow] = useState(null)

    return (
        <OrdersContext.Provider value={{ open, setOpen, currentRow, setCurrentRow }}>
            {children}
        </OrdersContext.Provider>
    )
}

export function useOrders() {
    const context = useContext(OrdersContext)
    if (!context) {
        throw new Error('useOrders must be used within OrdersProvider')
    }
    return context
}
