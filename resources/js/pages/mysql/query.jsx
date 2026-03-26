import { useState } from 'react'
import MysqlLayout from '@/layouts/mysql-layout'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Play, AlertCircle, Clock } from 'lucide-react'

export default function MysqlQuery({ databases }) {
    const [database, setDatabase] = useState('')
    const [sql, setSql] = useState('')
    const [result, setResult] = useState(null)
    const [loading, setLoading] = useState(false)

    const handleRun = async () => {
        setLoading(true)
        setResult(null)
        try {
            const response = await axios.post(route('mysql.query.run'), { database, sql })
            setResult(response.data)
        } catch (err) {
            setResult({ error: err.response?.data?.error ?? 'Query failed', columns: [], rows: [], time: 0 })
        } finally {
            setLoading(false)
        }
    }

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Query Runner</h1>
                    <p className="text-muted-foreground">Execute raw SQL queries against your MySQL server.</p>
                </div>

                <div className="space-y-3">
                    <div className="flex items-end gap-3">
                        <div className="w-52 space-y-1.5">
                            <Label>Database</Label>
                            <Select value={database} onValueChange={setDatabase}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Select database…" />
                                </SelectTrigger>
                                <SelectContent>
                                    {databases.map((db) => (
                                        <SelectItem key={db.name} value={db.name}>
                                            {db.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <Button onClick={handleRun} disabled={loading || !sql.trim()}>
                            <Play className="mr-2 h-4 w-4" />
                            {loading ? 'Running…' : 'Run'}
                        </Button>
                    </div>

                    <div className="space-y-1.5">
                        <Label>SQL</Label>
                        <textarea
                            className="w-full rounded-md border bg-background px-3 py-2 font-mono text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            rows={8}
                            value={sql}
                            onChange={(e) => setSql(e.target.value)}
                            placeholder="SELECT * FROM users LIMIT 10;"
                            spellCheck={false}
                        />
                    </div>
                </div>

                {result && (
                    <div className="space-y-3">
                        {result.error ? (
                            <Alert variant="destructive">
                                <AlertCircle className="h-4 w-4" />
                                <AlertDescription className="font-mono text-sm">{result.error}</AlertDescription>
                            </Alert>
                        ) : (
                            <>
                                <div className="flex items-center gap-4 text-sm text-muted-foreground">
                                    <span className="flex items-center gap-1">
                                        <Clock className="h-3.5 w-3.5" />
                                        {result.time}s
                                    </span>
                                    <span>{result.rows.length} row(s)</span>
                                </div>
                                {result.columns.length > 0 ? (
                                    <div className="overflow-x-auto rounded-lg border">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    {result.columns.map((col) => (
                                                        <TableHead key={col} className="font-mono">{col}</TableHead>
                                                    ))}
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {result.rows.map((row, i) => (
                                                    <TableRow key={i}>
                                                        {result.columns.map((col) => (
                                                            <TableCell key={col} className="font-mono text-sm">
                                                                {row[col] === null ? (
                                                                    <span className="italic text-muted-foreground">NULL</span>
                                                                ) : (
                                                                    String(row[col])
                                                                )}
                                                            </TableCell>
                                                        ))}
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>
                                ) : (
                                    <p className="text-sm text-muted-foreground">Query executed. No rows returned.</p>
                                )}
                            </>
                        )}
                    </div>
                )}
            </div>
        </MysqlLayout>
    )
}
