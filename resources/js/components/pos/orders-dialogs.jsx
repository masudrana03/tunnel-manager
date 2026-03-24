import { useOrders } from './orders-provider'
import { OrderDetailDrawer } from './order-detail-drawer'

export function OrdersDialogs() {
    const { open, setOpen, currentRow } = useOrders()

    const handleClose = () => {
        setOpen('details')
        setTimeout(() => setCurrentRow(null), 500)
    }

    return (
        <>
            {currentRow && (
                <OrderDetailDrawer
                    key={`order-details-${currentRow.id}`}
                    open={open === 'details'}
                    onOpenChange={handleClose}
                    order={currentRow}
                />
            )}
        </>
    )
}
