import { useState } from 'react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog'
import { UserIcon, XIcon } from 'lucide-react'
import { useCartStore } from '@/stores/cart-store'

export function CustomerSearch({ open, onOpenChange }) {
    const { customer, setCustomer } = useCartStore()
    const [customerName, setCustomerName] = useState('')

    const handleSaveCustomer = () => {
        if (customerName.trim()) {
            setCustomer({ name: customerName.trim() })
            onOpenChange(false)
            setCustomerName('')
        }
    }

    const handleClearCustomer = () => {
        setCustomer(null)
    }

    return (
        <>
            <Button
                type="button"
                variant="outline"
                onClick={() => onOpenChange(true)}
                className="w-full justify-start"
            >
                {customer ? (
                    <div className="flex items-center gap-2">
                        <UserIcon className="size-4" />
                        <span>{customer.name}</span>
                    </div>
                ) : (
                    <div className="flex items-center gap-2 text-muted-foreground">
                        <UserIcon className="size-4" />
                        <span>Select Customer (Walk-in)</span>
                    </div>
                )}
            </Button>

            {customer && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={handleClearCustomer}
                    className="w-full text-destructive"
                >
                    <XIcon className="size-3 mr-1" />
                    Remove Customer
                </Button>
            )}

            <Dialog open={open} onOpenChange={onOpenChange}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Customer Information</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-4 py-4">
                        <div className="space-y-2">
                            <Label htmlFor="customer-name">Customer Name</Label>
                            <Input
                                id="customer-name"
                                type="text"
                                value={customerName}
                                onChange={(e) => setCustomerName(e.target.value)}
                                placeholder="Enter customer name..."
                            />
                            <p className="text-xs text-muted-foreground">
                                Full customer management coming in Phase 3
                            </p>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            onClick={handleSaveCustomer}
                            disabled={!customerName.trim()}
                        >
                            Save Customer
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    )
}
