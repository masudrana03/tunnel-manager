import {
    LayoutDashboard,
    FolderGit2,
    ScrollText,
    Network,
    Settings,
    UserCog,
    Wrench,
    Palette,
    Bell,
    Monitor,
    Cable,
    AppWindow,
    Shield,
} from 'lucide-react'
import { usePage } from '@inertiajs/react'
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarRail,
} from '@/components/ui/sidebar'
import { NavGroup } from '@/components/layout/nav-group'
import { NavUser } from '@/components/layout/nav-user'

const sidebarData = {
    navMainGroups: [
        {
            title: null,
            items: [
                {
                    title: 'Apps',
                    url: '/apps',
                    icon: AppWindow,
                },
            ],
        },
        {
            title: 'Services',
            items: [
                {
                    title: 'Dashboard',
                    url: '/dashboard',
                    icon: LayoutDashboard,
                },
                {
                    title: 'Projects',
                    url: '/projects',
                    icon: FolderGit2,
                },
                {
                    title: 'Tunnel Configs',
                    url: '/tunnel-configs',
                    icon: Cable,
                },
                {
                    title: 'Live Logs',
                    url: '/logs',
                    icon: ScrollText,
                },
                {
                    title: 'Valet',
                    url: '/valet',
                    icon: LayoutDashboard,
                },
            ],
        },
    ],
    navOtherGroups: [
        {
            title: 'Other',
            items: [
                {
                    title: 'Settings',
                    icon: Settings,
                    items: [
                        {
                            title: 'Profile',
                            url: '/settings/profile',
                            icon: UserCog,
                        },
                        {
                            title: 'Account',
                            url: '/settings/account',
                            icon: Wrench,
                        },
                        {
                            title: 'Appearance',
                            url: '/settings/appearance',
                            icon: Palette,
                        },
                        {
                            title: 'Notifications',
                            url: '/settings/notifications',
                            icon: Bell,
                        },
                        {
                            title: 'Display',
                            url: '/settings/display',
                            icon: Monitor,
                        },
                        {
                            title: 'System',
                            url: '/settings/system',
                            icon: Shield,
                        },
                    ],
                },
            ],
        },
    ],
}

export default function AppSidebar() {
    const { auth } = usePage().props

    const user = auth?.user ? {
        name: auth.user.name,
        email: auth.user.email,
        avatar: auth.user.avatar || null,
    } : {
        name: 'Guest',
        email: 'guest@example.com',
        avatar: null,
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <div className="flex items-center gap-3 px-2 py-2">
                    <div className="flex size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shrink-0">
                        <Network className="size-4" />
                    </div>
                    <div className="grid flex-1 text-start text-sm leading-tight">
                        <span className="truncate font-semibold">TunnelManager</span>
                        <span className="truncate text-xs text-muted-foreground">Cloudflare Tunnel Manager</span>
                    </div>
                </div>
            </SidebarHeader>
            <SidebarContent>
                {sidebarData.navMainGroups.map((props) => (
                    <NavGroup key={props.title} {...props} />
                ))}
{sidebarData.navOtherGroups.map((props) => (
                    <NavGroup key={props.title} {...props} />
                ))}
            </SidebarContent>
            <SidebarFooter>
                <NavUser user={user} />
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    )
}
