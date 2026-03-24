import { Play, Square, Loader2 } from 'lucide-react'
import { Button } from '@/components/ui/button'

export function StartStopButton({ project, status, loading, onStart, onStop }) {
    const isRunning = status === 'running'

    return (
        <Button
            size='sm'
            variant={isRunning ? 'destructive' : 'default'}
            disabled={!!loading}
            onClick={() => (isRunning ? onStop(project) : onStart(project))}
        >
            {loading ? (
                <Loader2 className='h-3.5 w-3.5 animate-spin' />
            ) : isRunning ? (
                <>
                    <Square className='mr-1 h-3.5 w-3.5' />
                    Stop
                </>
            ) : (
                <>
                    <Play className='mr-1 h-3.5 w-3.5' />
                    Start
                </>
            )}
        </Button>
    )
}
