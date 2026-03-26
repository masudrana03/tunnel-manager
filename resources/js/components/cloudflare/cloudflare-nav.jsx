import { Link, usePage } from '@inertiajs/react'
import { LayoutDashboard, FolderGit2, Cable, ScrollText } from 'lucide-react'
import { cn } from '@/lib/utils'

const cloudflareLinks = [
    { title: 'Dashboard', url: '/dashboard', icon: LayoutDashboard, exact: true },
    { title: 'Projects', url: '/projects', icon: FolderGit2 },
    { title: 'Tunnel Configs', url: '/tunnel-configs', icon: Cable },
    { title: 'Live Logs', url: '/logs', icon: ScrollText, exact: true },
]

export function CloudflareNav() {
    const { url } = usePage()

    return (
        <div className="border-b bg-card">
            <nav className="flex gap-0 overflow-x-auto px-4">
                {cloudflareLinks.map((link) => {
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
