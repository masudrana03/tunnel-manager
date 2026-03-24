import AppSidebar from '@/components/app-sidebar'
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar'
import { Toaster } from '@/components/ui/sonner'

export default function AppLayout({ children }) {
    // Get sidebar state from cookie
    const getCookie = (name) => {
        const value = `; ${document.cookie}`
        const parts = value.split(`; ${name}=`)
        if (parts.length === 2) return parts.pop().split(';').shift()
        return null
    }

    const defaultOpen = getCookie('sidebar_state') !== 'false'

    return (
        <SidebarProvider defaultOpen={defaultOpen}>
            <AppSidebar />
            <SidebarInset className="flex min-h-svh flex-col">
                {children}
            </SidebarInset>
            <Toaster />
        </SidebarProvider>
    )
}
