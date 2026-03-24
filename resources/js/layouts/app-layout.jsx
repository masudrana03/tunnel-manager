import { useState } from 'react'
import AppSidebar from '@/components/app-sidebar'
import TopBar from '@/components/top-bar'
import { cn } from '@/lib/utils'
import { Toaster } from '@/components/ui/sonner'

export default function AppLayout({ children }) {
    const [mobileOpen, setMobileOpen] = useState(false)

    return (
        <div className="flex h-screen overflow-hidden bg-background">
            {/* Mobile overlay */}
            {mobileOpen && (
                <div
                    className="fixed inset-0 z-20 bg-black/50 lg:hidden"
                    onClick={() => setMobileOpen(false)}
                />
            )}

            {/* Sidebar */}
            <div
                className={cn(
                    'fixed inset-y-0 left-0 z-30 transition-transform duration-200 lg:static lg:translate-x-0',
                    mobileOpen ? 'translate-x-0' : '-translate-x-full',
                )}
            >
                <AppSidebar />
            </div>

            {/* Main column */}
            <div className="flex flex-1 flex-col overflow-hidden">
                <TopBar
                    onMenuToggle={() => setMobileOpen(!mobileOpen)}
                    menuOpen={mobileOpen}
                />
                <main className="flex-1 overflow-y-auto">
                    {children}
                </main>
            </div>
            <Toaster />
        </div>
    )
}
