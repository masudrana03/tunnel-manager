import { useState, useRef, useEffect } from 'react'
import { Terminal as TerminalIcon, Play, Trash2, Loader2, History, FolderOpen } from 'lucide-react'
import ValetLayout from '@/layouts/valet-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'

const COMMAND_TYPES = [
    { id: 'composer', label: 'Composer' },
    { id: 'php', label: 'PHP' },
    { id: 'artisan', label: 'Artisan' },
]

const QUICK_COMMANDS = {
    composer: ['install', 'update', 'dump-autoload', 'require', '--version'],
    php: ['--version', '-i', '-r "phpinfo();"'],
    artisan: ['migrate', 'optimize', 'cache:clear', 'route:list', 'config:cache'],
}

const ENDPOINT_MAP = {
    composer: '/valet/terminal/composer',
    php: '/valet/terminal/php',
    artisan: '/valet/terminal/artisan',
}

export default function ValetTerminal() {
    const [commandType, setCommandType] = useState('composer')
    const [commandInput, setCommandInput] = useState('')
    const [cwd, setCwd] = useState('')
    const [output, setOutput] = useState('')
    const [running, setRunning] = useState(false)
    const [history, setHistory] = useState([])
    const [historyIndex, setHistoryIndex] = useState(-1)
    const outputRef = useRef(null)
    const inputRef = useRef(null)

    const runCommand = async (overrideInput) => {
        const input = overrideInput ?? commandInput
        if (!input.trim() || running) return

        const args = input.trim().split(/\s+/)
        const endpoint = ENDPOINT_MAP[commandType]

        setRunning(true)
        setHistory((h) => [{ type: commandType, input: input.trim() }, ...h.slice(0, 19)])
        setHistoryIndex(-1)
        setOutput((prev) => prev + `\n$ valet ${commandType} ${input.trim()}\n`)

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? ''
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ args, cwd: cwd.trim() || undefined }),
            })
            const data = await res.json()
            setOutput((prev) => prev + (data.output || data.error || '') + '\n')
        } catch {
            setOutput((prev) => prev + 'Error: Request failed\n')
        } finally {
            setRunning(false)
            setCommandInput('')
        }
    }

    useEffect(() => {
        if (outputRef.current) {
            outputRef.current.scrollTop = outputRef.current.scrollHeight
        }
    }, [output])

    const handleKeyDown = (e) => {
        if (e.key === 'Enter') {
            runCommand()
            return
        }

        if (e.key === 'ArrowUp') {
            e.preventDefault()
            const nextIndex = Math.min(historyIndex + 1, history.length - 1)
            setHistoryIndex(nextIndex)
            if (history[nextIndex]) {
                setCommandInput(history[nextIndex].input)
            }
            return
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault()
            const nextIndex = Math.max(historyIndex - 1, -1)
            setHistoryIndex(nextIndex)
            setCommandInput(nextIndex === -1 ? '' : (history[nextIndex]?.input ?? ''))
        }
    }

    const handleCommandTypeChange = (type) => {
        setCommandType(type)
        setCommandInput('')
        setHistoryIndex(-1)
        inputRef.current?.focus()
    }

    const clearOutput = () => {
        setOutput('')
    }

    return (
        <ValetLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Terminal</h1>
                        <p className="text-muted-foreground">
                            Run Composer, PHP, and Artisan commands via Valet.
                        </p>
                    </div>
                    <Button variant="outline" size="sm" onClick={clearOutput} disabled={!output}>
                        <Trash2 className="mr-2 h-4 w-4" />
                        Clear
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Command panel */}
                    <div className="lg:col-span-2 flex flex-col gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <TerminalIcon className="h-5 w-5" />
                                    Command
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-4">
                                {/* Working directory */}
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="cwd" className="flex items-center gap-1.5">
                                        <FolderOpen className="h-3.5 w-3.5" />
                                        Working directory
                                    </Label>
                                    <Input
                                        id="cwd"
                                        placeholder="/home/user/my-project"
                                        value={cwd}
                                        onChange={(e) => setCwd(e.target.value)}
                                    />
                                </div>

                                {/* Command type tabs */}
                                <div className="flex flex-col gap-1.5">
                                    <Label>Command type</Label>
                                    <Tabs value={commandType} onValueChange={handleCommandTypeChange}>
                                        <TabsList>
                                            {COMMAND_TYPES.map((ct) => (
                                                <TabsTrigger key={ct.id} value={ct.id}>
                                                    {ct.label}
                                                </TabsTrigger>
                                            ))}
                                        </TabsList>
                                    </Tabs>
                                </div>

                                {/* Quick commands */}
                                <div className="flex flex-col gap-1.5">
                                    <Label className="text-xs text-muted-foreground">Quick commands</Label>
                                    <div className="flex flex-wrap gap-1.5">
                                        {QUICK_COMMANDS[commandType].map((cmd) => (
                                            <Button
                                                key={cmd}
                                                variant="secondary"
                                                size="sm"
                                                className="h-7 text-xs"
                                                onClick={() => runCommand(cmd)}
                                                disabled={running}
                                            >
                                                {cmd}
                                            </Button>
                                        ))}
                                    </div>
                                </div>

                                {/* Command input row */}
                                <div className="flex flex-col gap-1.5">
                                    <Label htmlFor="command-input">
                                        Arguments for{' '}
                                        <code className="rounded bg-muted px-1 py-0.5 text-xs">
                                            valet {commandType}
                                        </code>
                                    </Label>
                                    <div className="flex gap-2">
                                        <Input
                                            id="command-input"
                                            ref={inputRef}
                                            placeholder={
                                                commandType === 'composer'
                                                    ? 'install --no-dev'
                                                    : commandType === 'php'
                                                      ? '--version'
                                                      : 'migrate --force'
                                            }
                                            value={commandInput}
                                            onChange={(e) => setCommandInput(e.target.value)}
                                            onKeyDown={handleKeyDown}
                                            disabled={running}
                                            className="font-mono text-sm"
                                        />
                                        <Button
                                            onClick={() => runCommand()}
                                            disabled={running || !commandInput.trim()}
                                        >
                                            {running ? (
                                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                            ) : (
                                                <Play className="mr-2 h-4 w-4" />
                                            )}
                                            {running ? 'Running…' : 'Run'}
                                        </Button>
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Use arrow keys to navigate command history.
                                    </p>
                                </div>
                            </CardContent>
                        </Card>

                        {/* Output */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center justify-between">
                                    <div className="flex items-center gap-2">
                                        <TerminalIcon className="h-5 w-5" />
                                        Output
                                    </div>
                                    {running && (
                                        <Badge variant="default" className="gap-1">
                                            <Loader2 className="h-3 w-3 animate-spin" />
                                            Running
                                        </Badge>
                                    )}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div
                                    ref={outputRef}
                                    className="rounded-lg bg-black p-4 font-mono text-xs text-green-400 overflow-auto max-h-[400px] whitespace-pre-wrap break-all min-h-[200px]"
                                >
                                    {output ? (
                                        output
                                    ) : (
                                        <span className="text-gray-500">
                                            Output will appear here after running a command…
                                        </span>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* History panel */}
                    <div>
                        <Card className="h-full">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <History className="h-5 w-5" />
                                    History
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                {history.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No commands run yet.
                                    </p>
                                ) : (
                                    <ul className="flex flex-col gap-1">
                                        {history.map((entry, idx) => (
                                            <li key={idx}>
                                                <button
                                                    className="w-full text-left rounded px-2 py-1.5 text-xs font-mono hover:bg-muted transition-colors"
                                                    onClick={() => {
                                                        setCommandType(entry.type)
                                                        setCommandInput(entry.input)
                                                        inputRef.current?.focus()
                                                    }}
                                                    title="Click to restore"
                                                >
                                                    <span className="text-muted-foreground">
                                                        {entry.type}{' '}
                                                    </span>
                                                    {entry.input}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </ValetLayout>
    )
}
