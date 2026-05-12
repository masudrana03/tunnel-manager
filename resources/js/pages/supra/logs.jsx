import { useState, useEffect, useCallback, useRef } from 'react'
import { ScrollText, Play, Square, Trash2, Loader2, Server } from 'lucide-react'
import ValetLayout from '@/layouts/supra-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'

const SERVICES = [
    { id: 'nginx', name: 'Nginx', icon: Server },
    { id: 'php-fpm', name: 'PHP-FPM', icon: Server },
    { id: 'dnsmasq', name: 'DnsMasq', icon: Server },
]

export default function ValetLogs() {
    const [activeService, setActiveService] = useState('nginx')
    const [logs, setLogs] = useState('')
    const [isStreaming, setIsStreaming] = useState(false)
    const [isLoading, setIsLoading] = useState(false)
    const logContainerRef = useRef(null)

    const fetchLogs = useCallback(async (service) => {
        setIsLoading(true)
        try {
            const response = await fetch(`/supra/logs/get?service=${service}&lines=1000`)
            const data = await response.json()
            setLogs(data.logs || '')
        } catch (error) {
            console.error('Failed to fetch logs:', error)
            setLogs('Failed to load logs.')
        }
        setIsLoading(false)
    }, [])

    useEffect(() => {
        fetchLogs(activeService)
    }, [activeService, fetchLogs])

    const handleServiceChange = (service) => {
        if (isStreaming) {
            stopStreaming()
        }
        setActiveService(service)
    }

    const startStreaming = useCallback(() => {
        if (isStreaming) return

        setIsStreaming(true)
        const eventSource = new EventSource(`/supra/logs/stream?service=${activeService}`)

        eventSource.onmessage = (event) => {
            const data = event.data.trim()
            if (data && !data.startsWith('data:')) {
                setLogs((prev) => {
                    const newLogs = prev + data + '\n'
                    // Keep only last 5000 lines to prevent memory issues
                    const lines = newLogs.split('\n')
                    const trimmed = lines.slice(-5000)
                    return trimmed.join('\n')
                })
            }
        }

        eventSource.onerror = () => {
            eventSource.close()
            setIsStreaming(false)
        }

        return () => {
            eventSource.close()
        }
    }, [activeService, isStreaming])

    const stopStreaming = useCallback(() => {
        setIsStreaming(false)
    }, [])

    const clearLogs = () => {
        setLogs('')
    }

    const scrollToBottom = () => {
        if (logContainerRef.current) {
            logContainerRef.current.scrollTop = logContainerRef.current.scrollHeight
        }
    }

    useEffect(() => {
        if (isStreaming) {
            scrollToBottom()
        }
    }, [logs, isStreaming])

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Logs</h1>
                        <p className="text-muted-foreground">
                            View real-time logs from Valet services.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        {isStreaming ? (
                            <Button variant="destructive" size="sm" onClick={stopStreaming}>
                                <Square className="mr-2 h-4 w-4" />
                                Stop
                            </Button>
                        ) : (
                            <Button variant="default" size="sm" onClick={startStreaming}>
                                <Play className="mr-2 h-4 w-4" />
                                Stream
                            </Button>
                        )}
                        <Button variant="outline" size="sm" onClick={clearLogs}>
                            <Trash2 className="mr-2 h-4 w-4" />
                            Clear
                        </Button>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ScrollText className="h-5 w-5" />
                            Service Logs
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Tabs value={activeService} onValueChange={handleServiceChange}>
                            <TabsList>
                                {SERVICES.map((service) => (
                                    <TabsTrigger key={service.id} value={service.id}>
                                        {service.name}
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                            {SERVICES.map((service) => (
                                <TabsContent key={service.id} value={service.id} className="mt-4">
                                    <div className="space-y-4">
                                        <div className="flex items-center justify-between">
                                            <div className="text-sm text-muted-foreground">
                                                {isStreaming && activeService === service.id ? (
                                                    <Badge variant="default" className="gap-1">
                                                        <Loader2 className="h-3 w-3 animate-spin" />
                                                        Live
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="secondary">Static</Badge>
                                                )}
                                            </div>
                                            {isStreaming && activeService === service.id && (
                                                <Button variant="ghost" size="sm" onClick={scrollToBottom}>
                                                    Scroll to bottom
                                                </Button>
                                            )}
                                        </div>
                                        <div
                                            ref={logContainerRef}
                                            className="rounded-lg bg-black p-4 font-mono text-xs text-green-500 overflow-auto max-h-[600px] whitespace-pre-wrap break-all"
                                        >
                                            {isLoading ? (
                                                <div className="flex items-center gap-2 text-gray-400">
                                                    <Loader2 className="h-4 w-4 animate-spin" />
                                                    Loading logs...
                                                </div>
                                            ) : logs ? (
                                                logs
                                            ) : (
                                                <span className="text-gray-400">No logs available</span>
                                            )}
                                        </div>
                                    </div>
                                </TabsContent>
                            ))}
                        </Tabs>
                    </CardContent>
                </Card>
            </div>
        </ValetLayout>
    )
}
