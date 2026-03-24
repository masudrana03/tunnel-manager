import { useState, useEffect } from 'react'
import { Link, router, usePage } from '@inertiajs/react'
import { PanelLeft, Search, Sun, Moon, Settings, X, Menu, Bell, LayoutDashboard, Package, Users, FileText } from 'lucide-react'
import { cn } from '@/lib/utils'
import { useThemeStore } from '@/stores/theme-store'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu'
import { Popover, PopoverTrigger, PopoverContent } from '@/components/ui/popover'
import {
    CommandDialog,
    CommandInput,
    CommandList,
    CommandEmpty,
    CommandGroup,
    CommandItem,
    CommandSeparator,
} from '@/components/ui/command'

const topNavItems = [
    { label: 'Overview', href: '/dashboard' },
    { label: 'Customers', href: '#' },
    { label: 'Products', href: '#' },
    { label: 'Settings', href: '/settings/profile' },
]

const searchItems = [
    { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
    { label: 'Customers', href: '#', icon: Users },
    { label: 'Products', href: '#', icon: Package },
    { label: 'Settings', href: '/settings/profile', icon: Settings },
]

const notifications = [
    { title: 'New user registered', description: 'John Doe created an account', time: '5m ago' },
    { title: 'Payment received', description: '$1,999.00 from Olivia Martin', time: '1h ago' },
    { title: 'Server alert', description: 'High CPU usage detected', time: '2h ago' },
]

export default function TopBar({ onMenuToggle, menuOpen }) {
    const { auth } = usePage().props
    const { url } = usePage()
    const { theme, toggleTheme } = useThemeStore()
    const [searchOpen, setSearchOpen] = useState(false)
    const [unread, setUnread] = useState(notifications.length)

    // Handle keyboard shortcut for search
    useEffect(() => {
        function handleKey(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault()
                setSearchOpen(true)
            }
        }
        document.addEventListener('keydown', handleKey)
        return () => document.removeEventListener('keydown', handleKey)
    }, [])

    return (
        <header className="flex h-14 shrink-0 items-center gap-2 border-b bg-background px-4">
            {/* Mobile toggle */}
            <Button
                variant="ghost"
                size="icon"
                className="lg:hidden"
                onClick={onMenuToggle}
            >
                {menuOpen ? <X className="size-5" /> : <Menu className="size-5" />}
            </Button>

            {/* Sidebar toggle (desktop) */}
            <Button
                variant="ghost"
                size="icon"
                className="hidden lg:flex"
                onClick={onMenuToggle}
            >
                <PanelLeft className="size-5" />
            </Button>

            {/* Tab navigation */}
            <nav className="hidden items-center gap-1 lg:flex">
                {topNavItems.map((item) => {
                    const isActive = item.href !== '#' && url.startsWith(item.href)
                    return (
                        <Link
                            key={item.label}
                            href={item.href}
                            className={cn(
                                'rounded-md px-3 py-1.5 text-sm transition-colors',
                                isActive
                                    ? 'bg-muted font-medium text-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {item.label}
                        </Link>
                    )
                })}
            </nav>

            {/* Spacer */}
            <div className="flex-1" />

            {/* Search */}
            <Button
                variant="outline"
                size="sm"
                onClick={() => setSearchOpen(true)}
                className="h-8 w-48 justify-start text-sm text-muted-foreground lg:w-64"
            >
                <Search className="size-4" />
                <span className="hidden lg:inline ml-2">Search...</span>
                <kbd className="ml-auto hidden sm:inline-flex h-5 select-none items-center gap-0.5 rounded border bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                    ⌘K
                </kbd>
            </Button>

            <CommandDialog open={searchOpen} onOpenChange={setSearchOpen}>
                <CommandInput placeholder="Search..." />
                <CommandList>
                    <CommandEmpty>No results found.</CommandEmpty>
                    <CommandGroup heading="Navigation">
                        {searchItems.map((item) => {
                            const Icon = item.icon
                            return (
                                <CommandItem
                                    key={item.label}
                                    onSelect={() => {
                                        router.visit(item.href)
                                        setSearchOpen(false)
                                    }}
                                >
                                    <Icon className="size-4" />
                                    <span>{item.label}</span>
                                </CommandItem>
                            )
                        })}
                    </CommandGroup>
                    <CommandSeparator />
                    <CommandGroup heading="Actions">
                        <CommandItem key="settings" onSelect={() => { router.visit('/settings/profile'); setSearchOpen(false) }}>
                            <Settings className="size-4" />
                            <span>Go to Settings</span>
                        </CommandItem>
                        <CommandItem
                            key="logout"
                            onSelect={() => {
                                router.post('/logout')
                                setSearchOpen(false)
                            }}
                        >
                            <X className="size-4" />
                            <span>Log out</span>
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </CommandDialog>

            {/* Notifications */}
            <Popover>
                <PopoverTrigger asChild>
                    <Button variant="ghost" size="icon" className="relative">
                        <Bell className="size-5" />
                        {unread > 0 && (
                            <span className="absolute right-1.5 top-1.5 size-2 rounded-full bg-destructive" />
                        )}
                    </Button>
                </PopoverTrigger>
                <PopoverContent align="end" className="w-80 p-0">
                    <div className="p-3 border-b">
                        <h3 className="font-medium text-sm">Notifications</h3>
                        <p className="text-xs text-muted-foreground">
                            {unread} unread {unread === 1 ? 'notification' : 'notifications'}
                        </p>
                    </div>
                    <div className="max-h-80 overflow-y-auto">
                        {notifications.length === 0 ? (
                            <div className="p-4 text-center text-sm text-muted-foreground">
                                No new notifications
                            </div>
                        ) : (
                            notifications.map((notif, index) => (
                                <div
                                    key={index}
                                    className="flex flex-col gap-1 border-b p-3 last:border-0 hover:bg-accent cursor-pointer"
                                    onClick={() => setUnread(Math.max(0, unread - 1))}
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <p className="text-sm font-medium">{notif.title}</p>
                                        <span className="text-xs text-muted-foreground whitespace-nowrap">
                                            {notif.time}
                                        </span>
                                    </div>
                                    <p className="text-sm text-muted-foreground">{notif.description}</p>
                                </div>
                            ))
                        )}
                    </div>
                </PopoverContent>
            </Popover>

            {/* Theme toggle */}
            <Button
                variant="ghost"
                size="icon"
                onClick={toggleTheme}
                title={theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'}
            >
                {theme === 'dark' ? (
                    <Moon className="size-5" />
                ) : (
                    <Sun className="size-5" />
                )}
            </Button>

            {/* Settings */}
            <Button variant="ghost" size="icon" asChild>
                <Link href="/settings/profile">
                    <Settings className="size-5" />
                </Link>
            </Button>

            {/* User menu */}
            {auth?.user && (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="ghost" className="size-9 rounded-full p-0">
                            <Avatar className="size-8">
                                <AvatarFallback className="text-xs font-medium">
                                    {auth.user.name.slice(0, 2).toUpperCase()}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-56">
                        <DropdownMenuLabel>
                            <div>
                                <p className="font-medium">{auth.user.name}</p>
                                <p className="text-xs font-normal text-muted-foreground">{auth.user.email}</p>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href="/settings/profile">Profile</Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <Link href="/settings/password">Settings</Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            onClick={() => router.post('/logout')}
                        >
                            Log out
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            )}
        </header>
    )
}
