import { useState } from 'react'
import { router, Link } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'

// ── Brand SVG icons ────────────────────────────────────────────────────────────

function CloudflareIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M43.6 38.4c.2-.6.2-1.3 0-1.9l-1.2-3.3c-.4-1.2-1.6-2-2.9-2H16.8a.8.8 0 0 0-.8.9l.4 2.7c.2 1.4 1.4 2.4 2.8 2.4h23.5c.5 0 .9.4.9.9v.3Z"
                fill="#F6821F"
            />
            <path
                d="M44.8 39.3H18.1a1 1 0 0 0-1 1.1l.5 3a3 3 0 0 0 3 2.6h26.3c.4 0 .7-.3.7-.7v-.5c0-2.5-1.5-4.8-3.8-5.5Z"
                fill="#FBAD41"
            />
            <path
                d="M31.5 20.5a11.5 11.5 0 0 0-11 8.2 5.8 5.8 0 0 0-7.8 5.5c0 .3 0 .6.1.9h29.4a8 8 0 0 0-10.7-14.6Z"
                fill="#F6821F"
            />
        </svg>
    )
}

function PhpIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="32" cy="32" rx="30" ry="18" fill="#8892BE"/>
            <text x="32" y="38" textAnchor="middle" fill="white" fontSize="18" fontWeight="bold" fontFamily="monospace">php</text>
        </svg>
    )
}

function MySqlIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="32" cy="16" rx="20" ry="8" fill="#00758F"/>
            <rect x="12" y="16" width="40" height="32" fill="#00758F"/>
            <ellipse cx="32" cy="48" rx="20" ry="8" fill="#00758F"/>
            <ellipse cx="32" cy="16" rx="20" ry="8" fill="#F29111" opacity="0.3"/>
            <ellipse cx="32" cy="28" rx="20" ry="8" fill="#005E73"/>
            <ellipse cx="32" cy="28" rx="20" ry="8" fill="#F29111" opacity="0.15"/>
            <ellipse cx="32" cy="38" rx="20" ry="8" fill="#004F61"/>
            <text x="32" y="42" textAnchor="middle" fill="white" fontSize="8" fontWeight="bold" fontFamily="sans-serif">MySQL</text>
        </svg>
    )
}

function NodeIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <polygon points="32,4 58,18 58,46 32,60 6,46 6,18" fill="#539E43"/>
            <text x="32" y="38" textAnchor="middle" fill="white" fontSize="20" fontWeight="bold" fontFamily="sans-serif">N</text>
        </svg>
    )
}

function GitIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M59 29.6L34.4 5a3.4 3.4 0 0 0-4.8 0L24.9 9.7l6.1 6.1a4 4 0 0 1 5.1 5.1l5.9 5.9a4 4 0 1 1-2.4 2.4l-5.5-5.5v14.5a4 4 0 1 1-3.2 0V23.3a4 4 0 0 1-2.2-5.2L22.5 12 5 29.6a3.4 3.4 0 0 0 0 4.8l24.6 24.6a3.4 3.4 0 0 0 4.8 0L59 34.4a3.4 3.4 0 0 0 0-4.8Z" fill="#F05033"/>
        </svg>
    )
}

function ComposerIcon({ size = 32 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            {/* body */}
            <rect x="16" y="28" width="32" height="24" rx="4" fill="#F59E0B"/>
            {/* hat brim */}
            <rect x="10" y="26" width="44" height="6" rx="3" fill="#D97706"/>
            {/* hat top */}
            <rect x="20" y="10" width="24" height="18" rx="3" fill="#D97706"/>
            {/* face */}
            <circle cx="26" cy="38" r="3" fill="white" opacity="0.9"/>
            <circle cx="38" cy="38" r="3" fill="white" opacity="0.9"/>
            <path d="M26 46 Q32 50 38 46" stroke="white" strokeWidth="2" strokeLinecap="round" fill="none" opacity="0.9"/>
        </svg>
    )
}

const APP_ICONS = {
    cloudflared: CloudflareIcon,
    php:         PhpIcon,
    composer:    ComposerIcon,
    mysql:       MySqlIcon,
    git:         GitIcon,
    node:        NodeIcon,
}

const ICON_BG = {
    cloudflared: 'bg-orange-50',
    php:         'bg-indigo-50',
    composer:    'bg-amber-50',
    mysql:       'bg-blue-50',
    git:         'bg-red-50',
    node:        'bg-green-50',
}

// ── Categories ────────────────────────────────────────────────────────────────

const CATEGORIES = ['all', 'Tunnel', 'Runtime', 'Database', 'Version Control']

// ── AppCard ───────────────────────────────────────────────────────────────────

function AppCard({ app }) {
    const Icon = APP_ICONS[app.key]

    // Apps with a url → always navigate there (manage page).
    // Apps with only an installUrl → POST to trigger install.
    const handleButtonClick = (e) => {
        e.preventDefault()
        if (app.url) {
            router.visit(app.url)
        } else if (app.installUrl) {
            router.post(app.installUrl)
        }
    }

    const inner = (
        <>
            <div className="flex items-start justify-between">
                <div className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-xl ${ICON_BG[app.key] ?? 'bg-muted'}`}>
                    {Icon ? <Icon size={30} /> : <span className="text-sm font-bold">{app.initials}</span>}
                </div>
                <Button
                    size="sm"
                    variant={app.installed ? 'default' : 'outline'}
                    onClick={handleButtonClick}
                >
                    {app.installed ? 'Connected' : 'Connect'}
                </Button>
            </div>
            <div>
                <div className="flex items-center gap-2">
                    <p className="font-semibold text-sm">{app.name}</p>
                    <Badge variant="secondary" className="text-xs">{app.category}</Badge>
                </div>
                <p className="text-xs text-muted-foreground mt-1">{app.description}</p>
            </div>
        </>
    )

    if (app.url) {
        return (
            <Link
                href={app.url}
                className="rounded-xl border bg-card p-5 flex flex-col gap-3 shadow-sm hover:shadow-md hover:border-primary/40 transition-all cursor-pointer"
            >
                {inner}
            </Link>
        )
    }

    return (
        <div className="rounded-xl border bg-card p-5 flex flex-col gap-3 shadow-sm hover:shadow-md transition-shadow">
            {inner}
        </div>
    )
}

// ── Page ──────────────────────────────────────────────────────────────────────

export default function AppsIndex({ apps }) {
    const [search, setSearch] = useState('')
    const [category, setCategory] = useState('all')

    const filtered = apps
        .filter((a) => a.name.toLowerCase().includes(search.toLowerCase()))
        .filter((a) => category === 'all' || a.category === category)

    return (
        <AppLayout>
            <div className="space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">App Integrations</h1>
                    <p className="text-muted-foreground text-sm mt-1">
                        Here's a list of your apps for the integration!
                    </p>
                </div>

                <div className="flex items-center gap-3">
                    <Input
                        placeholder="Filter apps..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="max-w-xs"
                    />
                    <Select value={category} onValueChange={setCategory}>
                        <SelectTrigger className="w-40">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {CATEGORIES.map((cat) => (
                                <SelectItem key={cat} value={cat}>
                                    {cat === 'all' ? 'All Apps' : cat}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {filtered.length === 0 ? (
                    <p className="text-sm text-muted-foreground py-10 text-center">No apps found.</p>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {filtered.map((app) => (
                            <AppCard key={app.key} app={app} />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    )
}
