import {
    LayoutDashboard,
    Settings,
    UserCog,
    Wrench,
    Palette,
    Bell,
    Monitor,
    AppWindow,
    Shield,
    Code2,
    PackageOpen,
    Database,
    GitBranch,
    Cpu,
    FolderOpen,
    Image,
    Network,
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
import TunnelManagerLogo from '@/components/logo'

const ALL_SERVICES = [
    { key: 'cloudflared', title: 'Cloudflare', url: '/dashboard', icon: Network },
    { key: 'supra', title: 'Supra', url: '/supra', icon: LayoutDashboard },
    { key: 'php', title: 'PHP', url: '/apps/php', icon: Code2 },
    { key: 'composer', title: 'Composer', url: '/php', icon: PackageOpen },
    { key: 'mysql', title: 'MySQL', url: '/mysql', icon: Database },
    { key: 'git', title: 'Git', url: '/git', icon: GitBranch },
    { key: 'node', title: 'Node', url: '/node', icon: Cpu },
    { key: 'files', title: 'Files', url: '/files', icon: FolderOpen },
    { key: 'media', title: 'Media', url: '/media', icon: Image },
]

const navOtherGroups = [
    {
        title: 'Other',
        items: [
            {
                title: 'Settings',
                icon: Settings,
                items: [
                    { title: 'Profile', url: '/settings/profile', icon: UserCog },
                    { title: 'Account', url: '/settings/account', icon: Wrench },
                    { title: 'Appearance', url: '/settings/appearance', icon: Palette },
                    { title: 'Notifications', url: '/settings/notifications', icon: Bell },
                    { title: 'Display', url: '/settings/display', icon: Monitor },
                    { title: 'System', url: '/settings/system', icon: Shield },
                ],
            },
        ],
    },
]

export default function AppSidebar() {
    const { auth, connectedApps = {} } = usePage().props

    const user = auth?.user
        ? { name: auth.user.name, email: auth.user.email, avatar: auth.user.avatar || null }
        : { name: 'Guest', email: 'guest@example.com', avatar: null }

    const connectedServices = ALL_SERVICES.filter((s) => connectedApps[s.key])

    const navMainGroups = [
        {
            title: null,
            items: [{ title: 'Apps', url: '/apps', icon: AppWindow }],
        },
        ...(connectedServices.length > 0
            ? [{ title: 'Services', items: connectedServices }]
            : []),
    ]

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <div className="flex items-center gap-3 px-2 py-2">
                    <div className="flex size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shrink-0">
                        <TunnelManagerLogo className="size-5" />
                    </div>
                    <div className="grid flex-1 text-start text-sm leading-tight">
                        <span className="truncate font-semibold">TunnelManager</span>
                        <span className="truncate text-xs text-muted-foreground">Cloudflare Tunnel Manager</span>
                    </div>
                </div>
            </SidebarHeader>
            <SidebarContent>
                {navMainGroups.map((props) => (
                    <NavGroup key={props.title ?? 'apps'} {...props} />
                ))}
                {navOtherGroups.map((props) => (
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
