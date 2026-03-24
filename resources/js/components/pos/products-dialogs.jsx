import { useProducts } from './products-provider'
import { ProductsActionDialog } from './products-action-dialog'
import { ProductsDeleteDialog } from './products-delete-dialog'
import { StockAdjustmentDialog } from './stock-adjustment-dialog'
import { CategoryActionDialog } from './category-action-dialog'
import { CategoryDeleteDialog } from './category-delete-dialog'

export function ProductsDialogs({ categories }) {
    const { open, setOpen, currentRow, setCurrentRow } = useProducts()

    const handleClose = (type) => () => {
        setOpen(type)
        setTimeout(() => setCurrentRow(null), 500)
    }

    return (
        <>
            <ProductsActionDialog
                key='product-add'
                open={open === 'add'}
                onOpenChange={() => setOpen('add')}
                categories={categories}
            />
            <CategoryActionDialog
                key='category-add'
                open={open === 'add-category'}
                onOpenChange={() => setOpen('add-category')}
            />
            {currentRow && (
                <>
                    <ProductsActionDialog
                        key={`product-edit-${currentRow.id}`}
                        open={open === 'edit'}
                        onOpenChange={handleClose('edit')}
                        currentRow={currentRow}
                        categories={categories}
                    />
                    <StockAdjustmentDialog
                        key={`stock-adjust-${currentRow.id}`}
                        open={open === 'adjust-stock'}
                        onOpenChange={handleClose('adjust-stock')}
                        currentRow={currentRow}
                    />
                    <ProductsDeleteDialog
                        key={`product-delete-${currentRow.id}`}
                        open={open === 'delete'}
                        onOpenChange={handleClose('delete')}
                        currentRow={currentRow}
                    />
                    <CategoryActionDialog
                        key={`category-edit-${currentRow.id}`}
                        open={open === 'edit-category'}
                        onOpenChange={handleClose('edit-category')}
                        currentRow={currentRow}
                    />
                    <CategoryDeleteDialog
                        key={`category-delete-${currentRow.id}`}
                        open={open === 'delete-category'}
                        onOpenChange={handleClose('delete-category')}
                        currentRow={currentRow}
                    />
                </>
            )}
        </>
    )
}
