import { Link, usePage } from '@inertiajs/react'
import { cn } from '@/lib/utils'
import AppLayout from '@/layouts/app-layout'

const navItems = [
    { label: 'Profile', href: '/settings/profile' },
    { label: 'Password', href: '/settings/password' },
    { label: 'Two-Factor Auth', href: '/settings/two-factor' },
    { label: 'Account', href: '/settings/account' },
    { label: 'Appearance', href: '/settings/appearance' },
    { label: 'Notifications', href: '/settings/notifications' },
    { label: 'Display', href: '/settings/display' },
    { label: 'PHP & Composer', href: '/settings/php-composer' },
    { label: 'System', href: '/settings/system' },
]

export default function SettingsLayout({ title, description, children }) {
    const { url } = usePage()

    return (
        <AppLayout>
            <div className="space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Settings</h1>
                    <p className="text-sm text-muted-foreground">Manage your account preferences.</p>
                </div>

                <div className="flex flex-col gap-6 md:flex-row">
                    <nav className="flex shrink-0 flex-row gap-1 md:w-44 md:flex-col">
                        {navItems.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground',
                                    url.startsWith(item.href)
                                        ? 'bg-accent text-accent-foreground'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex-1">
                        <div className="mb-4">
                            <h2 className="text-lg font-semibold">{title}</h2>
                            {description && (
                                <p className="text-sm text-muted-foreground">{description}</p>
                            )}
                        </div>
                        <div className="rounded-xl border bg-card p-6 card-shadow">{children}</div>
                    </div>
                </div>
            </div>
        </AppLayout>
    )
}
