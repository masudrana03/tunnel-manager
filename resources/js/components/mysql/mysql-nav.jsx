import { Link, usePage } from '@inertiajs/react'
import {
    LayoutDashboard,
    Database,
    Users,
    Terminal,
    ArrowDownUp,
    Settings2,
} from 'lucide-react'
import { cn } from '@/lib/utils'

const mysqlLinks = [
    { title: 'Overview', url: '/mysql', icon: LayoutDashboard, exact: true },
    { title: 'Databases', url: '/mysql/databases', icon: Database },
    { title: 'Users', url: '/mysql/users', icon: Users },
    { title: 'Query', url: '/mysql/query', icon: Terminal },
    { title: 'Import/Export', url: '/mysql/import-export', icon: ArrowDownUp },
    { title: 'Settings', url: '/mysql/settings', icon: Settings2 },
]

export function MysqlNav() {
    const { url } = usePage()

    return (
        <div className="border-b bg-card">
            <nav className="flex gap-0 overflow-x-auto px-4">
                {mysqlLinks.map((link) => {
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
