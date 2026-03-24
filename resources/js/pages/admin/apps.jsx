import { useState } from 'react'
import { ArrowDownAZ, ArrowUpAZ, SlidersHorizontal } from 'lucide-react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Separator } from '@/components/ui/separator'
import { toast } from 'sonner'

const apps = [
    { name: 'Telegram', connected: false, desc: 'Connect with Telegram for real-time communication.', color: 'bg-blue-500', initials: 'TG' },
    { name: 'Notion', connected: true, desc: 'Effortlessly sync Notion pages for seamless collaboration.', color: 'bg-gray-900', initials: 'NO' },
    { name: 'Figma', connected: true, desc: 'View and collaborate on Figma designs in one place.', color: 'bg-purple-500', initials: 'FI' },
    { name: 'Trello', connected: false, desc: 'Sync Trello cards for streamlined project management.', color: 'bg-blue-600', initials: 'TR' },
    { name: 'Slack', connected: false, desc: 'Integrate Slack for efficient team communication.', color: 'bg-green-600', initials: 'SL' },
    { name: 'Zoom', connected: true, desc: 'Host Zoom meetings directly from the dashboard.', color: 'bg-blue-700', initials: 'ZM' },
    { name: 'Stripe', connected: false, desc: 'Easily manage Stripe transactions and payments.', color: 'bg-indigo-600', initials: 'ST' },
    { name: 'Gmail', connected: true, desc: 'Access and manage Gmail messages effortlessly.', color: 'bg-red-500', initials: 'GM' },
    { name: 'Medium', connected: false, desc: 'Explore and share Medium stories on your dashboard.', color: 'bg-gray-800', initials: 'MD' },
    { name: 'Skype', connected: false, desc: 'Connect with Skype contacts seamlessly.', color: 'bg-sky-500', initials: 'SK' },
    { name: 'Docker', connected: false, desc: 'Effortlessly manage Docker containers on your dashboard.', color: 'bg-blue-500', initials: 'DK' },
    { name: 'GitHub', connected: false, desc: 'Streamline code management with GitHub integration.', color: 'bg-gray-900', initials: 'GH' },
    { name: 'GitLab', connected: false, desc: 'Efficiently manage code projects with GitLab integration.', color: 'bg-orange-500', initials: 'GL' },
    { name: 'Discord', connected: false, desc: 'Connect with Discord for seamless team communication.', color: 'bg-indigo-500', initials: 'DC' },
    { name: 'WhatsApp', connected: false, desc: 'Easily integrate WhatsApp for direct messaging.', color: 'bg-green-500', initials: 'WA' },
]

const appText = new Map([
    ['all', 'All Apps'],
    ['connected', 'Connected'],
    ['notConnected', 'Not Connected'],
])

export default function AppsPage() {
    const [sort, setSort] = useState('asc')
    const [appType, setAppType] = useState('all')
    const [searchTerm, setSearchTerm] = useState('')
    const [appStates, setAppStates] = useState(() =>
        Object.fromEntries(apps.map((a) => [a.name, a.connected])),
    )

    const filteredApps = apps
        .sort((a, b) =>
            sort === 'asc' ? a.name.localeCompare(b.name) : b.name.localeCompare(a.name),
        )
        .filter((app) =>
            appType === 'connected'
                ? appStates[app.name]
                : appType === 'notConnected'
                  ? !appStates[app.name]
                  : true,
        )
        .filter((app) => app.name.toLowerCase().includes(searchTerm.toLowerCase()))

    const handleToggle = (appName) => {
        const next = !appStates[appName]
        setAppStates((prev) => ({ ...prev, [appName]: next }))
        toast.success(next ? `Connected to ${appName}.` : `Disconnected from ${appName}.`)
    }

    return (
        <AppLayout>
            <div className='flex flex-col gap-4 p-6'>
                <div>
                    <h1 className='text-2xl font-bold tracking-tight'>App Integrations</h1>
                    <p className='text-muted-foreground'>
                        Here&apos;s a list of your apps for the integration!
                    </p>
                </div>
                <div className='my-4 flex items-end justify-between sm:my-0 sm:items-center'>
                    <div className='flex flex-col gap-4 sm:my-4 sm:flex-row'>
                        <Input
                            placeholder='Filter apps...'
                            className='h-9 w-40 lg:w-[250px]'
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                        />
                        <Select value={appType} onValueChange={setAppType}>
                            <SelectTrigger className='w-36'>
                                <SelectValue>{appText.get(appType)}</SelectValue>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value='all'>All Apps</SelectItem>
                                <SelectItem value='connected'>Connected</SelectItem>
                                <SelectItem value='notConnected'>Not Connected</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <Select value={sort} onValueChange={setSort}>
                        <SelectTrigger className='w-16'>
                            <SelectValue>
                                <SlidersHorizontal size={18} />
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent align='end'>
                            <SelectItem value='asc'>
                                <div className='flex items-center gap-4'>
                                    <ArrowUpAZ size={16} />
                                    <span>Ascending</span>
                                </div>
                            </SelectItem>
                            <SelectItem value='desc'>
                                <div className='flex items-center gap-4'>
                                    <ArrowDownAZ size={16} />
                                    <span>Descending</span>
                                </div>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <Separator className='shadow-sm' />
                <ul className='grid gap-4 overflow-auto pt-4 pb-16 md:grid-cols-2 lg:grid-cols-3'>
                    {filteredApps.map((app) => {
                        const isConnected = appStates[app.name]
                        return (
                            <li
                                key={app.name}
                                className='rounded-lg border p-4 hover:shadow-md'
                            >
                                <div className='mb-8 flex items-center justify-between'>
                                    <div
                                        className={`flex size-10 items-center justify-center rounded-lg ${app.color} p-2 text-xs font-bold text-white`}
                                    >
                                        {app.initials}
                                    </div>
                                    <Button
                                        variant='outline'
                                        size='sm'
                                        onClick={() => handleToggle(app.name)}
                                        className={
                                            isConnected
                                                ? 'border-blue-300 bg-blue-50 hover:bg-blue-100 dark:border-blue-700 dark:bg-blue-950 dark:hover:bg-blue-900'
                                                : ''
                                        }
                                    >
                                        {isConnected ? 'Connected' : 'Connect'}
                                    </Button>
                                </div>
                                <div>
                                    <h2 className='mb-1 font-semibold'>{app.name}</h2>
                                    <p className='line-clamp-2 text-gray-500'>{app.desc}</p>
                                </div>
                            </li>
                        )
                    })}
                </ul>
            </div>
        </AppLayout>
    )
}
