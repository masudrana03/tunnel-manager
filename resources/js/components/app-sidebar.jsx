import {
    LayoutDashboard,
    ListTodo,
    Package,
    MessagesSquare,
    Users,
    Shield,
    TriangleAlert,
    Settings,
    HelpCircle,
    Command,
    GalleryVerticalEnd,
    AudioWaveform,
    Lock,
    UserCog,
    Wrench,
    Palette,
    Bell,
    Monitor,
    FileX,
    ServerOff,
    Construction,
    UserX,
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
            name: 'Shadcn Admin',
            logo: Command,
            plan: 'Laravel + Inertia',
        },
        {
            name: 'Acme Inc',
            logo: GalleryVerticalEnd,
            plan: 'Enterprise',
        },
        {
            name: 'Acme Corp.',
            logo: AudioWaveform,
            plan: 'Startup',
        },
    ],
    navGroups: [
        {
            title: 'General',
            items: [
                {
                    title: 'Dashboard',
                    url: '/dashboard',
                    icon: LayoutDashboard,
                },
                {
                    title: 'Tasks',
                    url: '/tasks',
                    icon: ListTodo,
                },
                {
                    title: 'Apps',
                    url: '/apps',
                    icon: Package,
                },
                {
                    title: 'Chats',
                    url: '/chats',
                    badge: '3',
                    icon: MessagesSquare,
                },
                {
                    title: 'Users',
                    url: '/users',
                    icon: Users,
                },
            ],
        },
        {
            title: 'Pages',
            items: [
                {
                    title: 'Auth',
                    icon: Shield,
                    items: [
                        {
                            title: 'Sign In',
                            url: '/login',
                        },
                        {
                            title: 'Sign Up',
                            url: '/register',
                        },
                        {
                            title: 'Forgot Password',
                            url: '/forgot-password',
                        },
                    ],
                },
                {
                    title: 'Errors',
                    icon: TriangleAlert,
                    items: [
                        {
                            title: 'Unauthorized',
                            url: '/errors/401',
                            icon: Lock,
                        },
                        {
                            title: 'Forbidden',
                            url: '/errors/403',
                            icon: UserX,
                        },
                        {
                            title: 'Not Found',
                            url: '/errors/404',
                            icon: FileX,
                        },
                        {
                            title: 'Internal Server Error',
                            url: '/errors/500',
                            icon: ServerOff,
                        },
                        {
                            title: 'Maintenance Error',
                            url: '/errors/503',
                            icon: Construction,
                        },
                    ],
                },
            ],
        },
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
                    ],
                },
                {
                    title: 'Help Center',
                    url: '/help-center',
                    icon: HelpCircle,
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
                {sidebarData.navGroups.map((props) => (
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
