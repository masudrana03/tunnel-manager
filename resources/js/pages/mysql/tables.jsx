import { router } from '@inertiajs/react'
import MysqlLayout from '@/layouts/mysql-layout'
import { Button } from '@/components/ui/button'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import { ChevronLeft } from 'lucide-react'

export default function MysqlTables({ database, tables }) {
    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" onClick={() => router.visit('/mysql/databases')}>
                        <ChevronLeft className="h-4 w-4" />
                    </Button>
                    <div>
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <span
                                className="cursor-pointer hover:underline"
                                onClick={() => router.visit('/mysql/databases')}
                            >
                                Databases
                            </span>
                            <span>/</span>
                            <span className="font-mono font-medium text-foreground">{database}</span>
                        </div>
                        <h1 className="text-2xl font-bold tracking-tight">Tables</h1>
                    </div>
                </div>

                <div className="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Engine</TableHead>
                                <TableHead className="text-right">Rows (approx)</TableHead>
                                <TableHead className="text-right">Size</TableHead>
                                <TableHead>Comment</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {tables.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-center text-muted-foreground py-8">
                                        No tables found in <span className="font-mono">{database}</span>.
                                    </TableCell>
                                </TableRow>
                            ) : (
                                tables.map((table) => (
                                    <TableRow key={table.name}>
                                        <TableCell className="font-mono font-medium">{table.name}</TableCell>
                                        <TableCell>{table.engine}</TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {table.rows !== null ? table.rows.toLocaleString() : '—'}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">{table.size}</TableCell>
                                        <TableCell className="text-muted-foreground">{table.comment}</TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </MysqlLayout>
    )
}
