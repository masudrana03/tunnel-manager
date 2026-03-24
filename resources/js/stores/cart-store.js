import { create } from 'zustand'
import { persist } from 'zustand/middleware'

const TAX_RATE = 0.1

export const useCartStore = create(
    persist(
        (set, get) => ({
            items: [],
            customer: null,
            discount: 0,
            note: '',
            payments: [],
            useStoreCredit: false,
            useLoyaltyPoints: false,

            addItem: (product, quantity = 1) => set((state) => {
                const existingItemIndex = state.items.findIndex(
                    (item) => item.product.id === product.id
                )

                let newItems
                if (existingItemIndex >= 0) {
                    newItems = state.items.map((item, index) =>
                        index === existingItemIndex
                            ? { ...item, quantity: item.quantity + quantity }
                            : item
                    )
                } else {
                    newItems = [
                        ...state.items,
                        {
                            product,
                            quantity,
                            unit_price: product.price,
                            line_total: product.price * quantity,
                        },
                    ]
                }

                return { items: newItems }
            }),

            removeItem: (productId) => set((state) => ({
                items: state.items.filter((item) => item.product.id !== productId),
            })),

            updateQuantity: (productId, quantity) => set((state) => {
                if (quantity <= 0) {
                    return { items: state.items.filter((item) => item.product.id !== productId) }
                }

                return {
                    items: state.items.map((item) =>
                        item.product.id === productId
                            ? { ...item, quantity, line_total: item.unit_price * quantity }
                            : item
                    ),
                }
            }),

            updateItemDiscount: (productId, discountAmount) => set((state) => ({
                items: state.items.map((item) =>
                    item.product.id === productId
                        ? {
                            ...item,
                            discount_amount: discountAmount || 0,
                            line_total: item.unit_price * item.quantity - (discountAmount || 0),
                          }
                        : item
                ),
            })),

            updateDiscount: (amount) => set({ discount: amount }),

            setCustomer: (customer) => set({ customer }),

            setNote: (note) => set({ note }),

            setPayments: (payments) => set({ payments }),

            setUseStoreCredit: (use) => set({ useStoreCredit: use }),

            setUseLoyaltyPoints: (use) => set({ useLoyaltyPoints: use }),

            clearCart: () => set({
                items: [],
                customer: null,
                discount: 0,
                note: '',
                payments: [],
                useStoreCredit: false,
                useLoyaltyPoints: false,
            }),

            get subtotal() {
                return get().items.reduce((sum, item) => sum + item.line_total, 0)
            },

            get taxAmount() {
                return Math.round(get().subtotal * TAX_RATE * 100) / 100
            },

            get discountAmount() {
                return get().discount
            },

            get total() {
                return Math.round((get().subtotal + get().taxAmount - get().discountAmount) * 100) / 100
            },

            get itemCount() {
                return get().items.reduce((sum, item) => sum + item.quantity, 0)
            },
        }),
        {
            name: 'cart-storage',
            storage: {
                getItem: (name) => {
                    const str = sessionStorage.getItem(name)
                    return str ? JSON.parse(str) : null
                },
                setItem: (name, value) => {
                    sessionStorage.setItem(name, JSON.stringify(value))
                },
                removeItem: (name) => {
                    sessionStorage.removeItem(name)
                },
            },
        },
    ),
)
