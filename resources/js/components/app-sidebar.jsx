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
    Globe,
    Activity,
    Database,
    Share2,
    Terminal,
    Settings2,
    Download,
} from 'lucide-react'
import { usePage } from '@inertiajs/react'
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarRail,
} from '@/components/ui/sidebar'
import { TeamSwitcher } from '@/components/layout/team-switcher'
import { NavGroup } from '@/components/layout/nav-group'
import { NavUser } from '@/components/layout/nav-user'

const sidebarData = {
    teams: [
        {
            name: 'TunnelManager',
            logo: Network,
            plan: 'Cloudflare Tunnel Manager',
        },
    ],
    navMainGroups: [
        {
            title: 'Tunnel Manager',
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
                    title: 'Apps',
                    url: '/apps',
                    icon: AppWindow,
                },
            ],
        },
        {
            title: 'Valet',
            items: [
                {
                    title: 'Dashboard',
                    url: '/valet',
                    icon: LayoutDashboard,
                },
                {
                    title: 'Sites',
                    url: '/valet/sites',
                    icon: Globe,
                },
                {
                    title: 'Proxies',
                    url: '/valet/proxies',
                    icon: Network,
                },
                {
                    title: 'Logs',
                    url: '/valet/logs',
                    icon: ScrollText,
                },
                {
                    title: 'Diagnostics',
                    url: '/valet/diagnostics',
                    icon: Activity,
                },
                {
                    title: 'Databases',
                    url: '/valet/database',
                    icon: Database,
                },
                {
                    title: 'Share',
                    url: '/valet/share',
                    icon: Share2,
                },
                {
                    title: 'Terminal',
                    url: '/valet/terminal',
                    icon: Terminal,
                },
                {
                    title: 'Config',
                    url: '/valet/config',
                    icon: Settings2,
                },
                {
                    title: 'Install',
                    url: '/valet/install',
                    icon: Download,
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
                <TeamSwitcher teams={sidebarData.teams} />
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
