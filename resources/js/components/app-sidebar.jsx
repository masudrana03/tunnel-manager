import { Link, router, usePage } from '@inertiajs/react'
import { OverlayScrollbarsComponent } from 'overlayscrollbars-react'
import {
    LayoutDashboard,
    CheckSquare,
    AppWindow,
    MessageSquare,
    Users,
    Shield,
    TriangleAlert,
    Settings,
    HelpCircle,
    ChevronsUpDown,
    ChevronRight,
    Command,
} from 'lucide-react'
import { cn } from '@/lib/utils'
import { useSidebarStore } from '@/stores/sidebar-store'
import { Badge } from '@/components/ui/badge'
import { Collapsible, CollapsibleTrigger, CollapsibleContent } from '@/components/ui/collapsible'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu'

const navigation = [
    {
        section: 'General',
        items: [
            { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
            { label: 'Tasks', href: '/tasks', icon: CheckSquare },
            { label: 'Apps', href: '/apps', icon: AppWindow },
            { label: 'Chats', href: '/chats', icon: MessageSquare, badge: '3' },
            { label: 'Users', href: '/users', icon: Users },
        ],
    },
    {
        section: 'Pages',
        items: [
            {
                label: 'Auth',
                icon: Shield,
                children: [
                    { label: 'Sign In', href: '/login' },
                    { label: 'Sign Up', href: '/register' },
                    { label: 'Forgot Password', href: '/forgot-password' },
                ],
            },
            {
                label: 'Errors',
                icon: TriangleAlert,
                children: [
                    { label: '401 Unauthorized', href: '/errors/401' },
                    { label: '403 Forbidden', href: '/errors/403' },
                    { label: '404 Not Found', href: '/errors/404' },
                    { label: '500 Server Error', href: '/errors/500' },
                    { label: '503 Maintenance', href: '/errors/503' },
                ],
            },
        ],
    },
    {
        section: 'Other',
        items: [
            {
                label: 'Settings',
                icon: Settings,
                children: [
                    { label: 'Profile', href: '/settings/profile' },
                    { label: 'Password', href: '/settings/password' },
                    { label: 'Two-Factor Auth', href: '/settings/two-factor' },
                    { label: 'Account', href: '/settings/account' },
                    { label: 'Appearance', href: '/settings/appearance' },
                    { label: 'Notifications', href: '/settings/notifications' },
                    { label: 'Display', href: '/settings/display' },
                ],
            },
            { label: 'Help Center', href: '/help-center', icon: HelpCircle },
        ],
    },
]

function NavItem({ item }) {
    const { url } = usePage()
    const { openMenus, toggleMenu } = useSidebarStore()
    const hasChildren = Boolean(item.children?.length)
    const isOpen = openMenus.includes(item.label)
    const isActive = item.href && item.href !== '#' ? url.startsWith(item.href) : false
    const Icon = item.icon

    if (hasChildren) {
        return (
            <Collapsible open={isOpen} onOpenChange={() => toggleMenu(item.label)}>
                <CollapsibleTrigger asChild>
                    <button
                        className={cn(
                            'flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-sm transition-colors',
                            'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                        )}
                    >
                        <Icon className="size-4 shrink-0" />
                        <span className="flex-1 text-left">{item.label}</span>
                        <ChevronRight
                            className={cn(
                                'size-4 shrink-0 text-muted-foreground transition-transform duration-200',
                                isOpen && 'rotate-90',
                            )}
                        />
                    </button>
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <div className="ml-6 mt-0.5 space-y-0.5 border-l pl-3">
                        {item.children.map((child) => (
                            <Link
                                key={child.label}
                                href={child.href}
                                className={cn(
                                    'block rounded-md px-2 py-1.5 text-sm transition-colors',
                                    url === child.href
                                        ? 'font-medium text-foreground'
                                        : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                                )}
                            >
                                {child.label}
                            </Link>
                        ))}
                    </div>
                </CollapsibleContent>
            </Collapsible>
        )
    }

    return (
        <Link
            href={item.href}
            className={cn(
                'flex items-center gap-2 rounded-md px-2 py-1.5 text-sm transition-colors',
                isActive
                    ? 'bg-accent text-accent-foreground font-medium'
                    : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
            )}
        >
            <Icon className="size-4 shrink-0" />
            <span className="flex-1">{item.label}</span>
            {item.badge && (
                <Badge variant="secondary" className="ml-auto h-5 px-1.5 text-xs">
                    {item.badge}
                </Badge>
            )}
        </Link>
    )
}

export default function AppSidebar() {
    const { auth } = usePage().props

    return (
        <aside className="flex h-full w-[220px] shrink-0 flex-col border-r bg-sidebar">
            {/* Brand */}
            <div className="flex h-14 items-center px-4 border-b">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button className="flex w-full items-center gap-2 rounded-md px-1 py-1.5 hover:bg-accent">
                            <div className="flex size-6 shrink-0 items-center justify-center rounded-md bg-foreground text-background">
                                <Command className="size-3.5" />
                            </div>
                            <span className="text-sm font-semibold">Shadcn Admin</span>
                            <ChevronsUpDown className="size-4 shrink-0 text-muted-foreground" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-52" align="start">
                        <DropdownMenuLabel>Teams</DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>Shadcn Admin</DropdownMenuItem>
                        <DropdownMenuItem>Acme Corp.</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {/* Nav */}
            <OverlayScrollbarsComponent
                element="nav"
                className="flex-1 px-3 py-2"
                options={{ scrollbars: { theme: 'os-theme-thin-light', autoHide: 'scroll' } }}
                defer
            >
                {navigation.map((group, i) => (
                    <div key={i} className={cn('space-y-0.5', i > 0 && 'mt-4')}>
                        <p className="mb-1 px-2 text-xs font-medium uppercase tracking-wider text-muted-foreground/60">
                            {group.section}
                        </p>
                        {group.items.map((item) => (
                            <NavItem key={item.label} item={item} />
                        ))}
                    </div>
                ))}
            </OverlayScrollbarsComponent>

            {/* User footer */}
            {auth?.user && (
                <div className="mt-auto border-t p-3">
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <button className="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 hover:bg-accent">
                                <Avatar className="size-8">
                                    <AvatarFallback>
                                        {auth.user.name.charAt(0).toUpperCase()}
                                    </AvatarFallback>
                                </Avatar>
                                <div className="min-w-0 flex-1 text-left">
                                    <p className="truncate text-sm font-medium">{auth.user.name}</p>
                                    <p className="truncate text-xs text-muted-foreground">{auth.user.email}</p>
                                </div>
                                <ChevronsUpDown className="ml-auto size-4 text-muted-foreground" />
                            </button>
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
                </div>
            )}
        </aside>
    )
}
