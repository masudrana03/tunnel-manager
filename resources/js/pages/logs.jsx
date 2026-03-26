import { useState, useEffect, useRef } from 'react'
import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Button } from '@/components/ui/button'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { cn } from '@/lib/utils'
import { useLogStream } from '@/hooks/use-log-stream'
import { toast } from 'sonner'

function LogLine({ line }) {
    const lower = line.toLowerCase()
    const colorClass =
        lower.includes('err') || lower.includes('error')
            ? 'text-red-400'
            : lower.includes('warn')
              ? 'text-yellow-400'
              : 'text-zinc-300'

    return <div className={cn('leading-relaxed', colorClass)}>{line}</div>
}

export default function Logs({ projects, selectedProjectId }) {
    const [projectId, setProjectId] = useState(
        selectedProjectId ? Number(selectedProjectId) : (projects[0]?.id ?? null)
    )
    const { lines, connected, clear } = useLogStream(projectId)
    const bottomRef = useRef(null)

    useEffect(() => {
        bottomRef.current?.scrollIntoView({ behavior: 'smooth' })
    }, [lines])

    const copyToClipboard = () => {
        navigator.clipboard.writeText(lines.join('\n'))
        toast.success('Logs copied to clipboard.')
    }

    const downloadTxt = () => {
        const blob = new Blob([lines.join('\n')], { type: 'text/plain' })
        const url = URL.createObjectURL(blob)
        const a = document.createElement('a')
        a.href = url
        a.download = `tunnel-${projectId}.log`
        a.click()
        URL.revokeObjectURL(url)
    }

    const selectedProject = projects.find((p) => p.id === projectId)

    return (
        <CloudflareLayout>
            <div className='flex flex-1 flex-col gap-4 p-6'>
                <div className='flex flex-wrap items-center justify-between gap-4'>
                    <div>
                        <h2 className='text-2xl font-bold tracking-tight'>Live Logs</h2>
                        <p className='text-muted-foreground'>
                            Real-time tunnel output stream.
                        </p>
                    </div>
                    <div className='flex flex-wrap items-center gap-2'>
                        <Select
                            value={projectId ? String(projectId) : ''}
                            onValueChange={(v) => setProjectId(Number(v))}
                        >
                            <SelectTrigger className='w-[200px]'>
                                <SelectValue placeholder='Select project...' />
                            </SelectTrigger>
                            <SelectContent>
                                {projects.map((project) => (
                                    <SelectItem key={project.id} value={String(project.id)}>
                                        {project.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Button variant='outline' size='sm' onClick={copyToClipboard} disabled={!lines.length}>
                            Copy
                        </Button>
                        <Button variant='outline' size='sm' onClick={downloadTxt} disabled={!lines.length}>
                            Download
                        </Button>
                        <Button variant='ghost' size='sm' onClick={clear} disabled={!lines.length}>
                            Clear
                        </Button>
                        <span
                            title={connected ? 'Connected' : 'Disconnected'}
                            className={cn(
                                'h-2.5 w-2.5 rounded-full',
                                connected ? 'bg-green-500' : 'bg-muted-foreground'
                            )}
                        />
                    </div>
                </div>

                <div className='flex-1 overflow-y-auto rounded-lg bg-zinc-950 p-4 font-mono text-sm dark:bg-black' style={{ minHeight: '400px', maxHeight: 'calc(100vh - 14rem)' }}>
                    {lines.length === 0 ? (
                        <p className='text-zinc-500'>
                            {projectId
                                ? 'Waiting for log output...'
                                : 'Select a project to view its logs.'}
                        </p>
                    ) : (
                        lines.map((line, i) => <LogLine key={i} line={line} />)
                    )}
                    <div ref={bottomRef} />
                </div>
            </div>
        </CloudflareLayout>
    )
}
