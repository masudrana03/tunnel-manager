import { router } from '@inertiajs/react'
import { toast } from 'sonner'
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog'

export function ProductsDeleteDialog({ open, onOpenChange, currentRow }) {
    if (!currentRow) return null

    function handleDelete() {
        router.delete(route('pos.products.destroy', currentRow.id), {
            onSuccess: () => {
                toast.success('Product deleted successfully!')
                onOpenChange()
            },
            onError: () => {
                toast.error('Failed to delete product.')
            },
        })
    }

    return (
        <AlertDialog open={open} onOpenChange={onOpenChange}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Product</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete <strong>{currentRow.name}</strong>?
                        This action will soft delete the product. You can restore it later if needed.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction onClick={handleDelete} className='bg-destructive text-destructive-foreground hover:bg-destructive/90'>
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    )
}
