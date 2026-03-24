import { cn } from '@/lib/utils'

const config = {
    running: {
        dot: 'bg-green-500',
        text: 'text-green-700 dark:text-green-400',
        label: 'Running',
    },
    stopped: {
        dot: 'bg-yellow-500',
        text: 'text-yellow-700 dark:text-yellow-400',
        label: 'Stopped',
    },
    error: {
        dot: 'bg-red-500',
        text: 'text-red-700 dark:text-red-400',
        label: 'Error',
    },
}

export function StatusBadge({ status }) {
    const c = config[status] ?? config.stopped

    return (
        <span className={cn('inline-flex items-center gap-1.5 text-xs font-medium', c.text)}>
            <span className={cn('h-2 w-2 rounded-full', c.dot)} />
            {c.label}
        </span>
    )
}
