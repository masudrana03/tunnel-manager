import { Link, usePage } from '@inertiajs/react'
import {
    LayoutDashboard,
    Globe,
    Network,
    ScrollText,
    Activity,
    Database,
    Share2,
    Terminal,
    Settings2,
    Download,
} from 'lucide-react'
import { cn } from '@/lib/utils'

const valetLinks = [
    { title: 'Overview', url: '/supra', icon: LayoutDashboard, exact: true },
    { title: 'Sites', url: '/supra/sites', icon: Globe },
    { title: 'Proxies', url: '/supra/proxies', icon: Network },
    { title: 'Logs', url: '/supra/logs', icon: ScrollText },
    { title: 'Diagnostics', url: '/supra/diagnostics', icon: Activity },
    { title: 'Databases', url: '/supra/database', icon: Database },
    { title: 'Share', url: '/supra/share', icon: Share2 },
    { title: 'Terminal', url: '/supra/terminal', icon: Terminal },
    { title: 'Config', url: '/supra/config', icon: Settings2 },
    { title: 'Install', url: '/supra/install', icon: Download },
]

export function ValetNav() {
    const { url } = usePage()

    return (
        <div className="border-b bg-card">
            <nav className="flex gap-0 overflow-x-auto px-4">
                {valetLinks.map((link) => {
                    const isActive = link.exact
                        ? url === link.url
                        : url === link.url || url.startsWith(link.url + '/')

                    return (
                        <Link
                            key={link.url}
                            href={link.url}
                            className={cn(
                                'flex items-center gap-2 whitespace-nowrap border-b-2 px-3 py-3 text-sm font-medium transition-colors',
                                isActive
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-muted-foreground hover:text-foreground hover:border-muted-foreground/40',
                            )}
                        >
                            <link.icon className="h-4 w-4" />
                            {link.title}
                        </Link>
                    )
                })}
            </nav>
        </div>
    )
}
