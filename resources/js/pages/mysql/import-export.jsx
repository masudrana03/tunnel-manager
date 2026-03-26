import { useRef, useState } from 'react'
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
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Download, Upload } from 'lucide-react'

export default function MysqlImportExport({ databases }) {
    const [exportDb, setExportDb] = useState('')
    const [importDb, setImportDb] = useState('')
    const [importLoading, setImportLoading] = useState(false)
    const [importStatus, setImportStatus] = useState(null)
    const fileRef = useRef(null)

    const handleImport = async (e) => {
        e.preventDefault()
        const file = fileRef.current?.files?.[0]

        if (!file || !importDb) {
            return
        }

        setImportLoading(true)
        setImportStatus(null)

        const formData = new FormData()
        formData.append('file', file)
        formData.append('database', importDb)

        try {
            await axios.post(route('mysql.import'), formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })
            setImportStatus('success')

            if (fileRef.current) {
                fileRef.current.value = ''
            }
        } catch (err) {
            setImportStatus(err.response?.data?.error ?? 'Import failed')
        } finally {
            setImportLoading(false)
        }
    }

    return (
        <MysqlLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Import / Export</h1>
                    <p className="text-muted-foreground">Backup and restore MySQL databases.</p>
                </div>

                <div className="grid gap-6 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Download className="h-5 w-5" />
                                Export Database
                            </CardTitle>
                            <CardDescription>Download a SQL dump of a database.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-1.5">
                                <Label>Database</Label>
                                <Select value={exportDb} onValueChange={setExportDb}>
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
                            <Button asChild disabled={!exportDb}>
                                <a href={exportDb ? route('mysql.export', { name: exportDb }) : '#'}>
                                    <Download className="mr-2 h-4 w-4" />
                                    Download SQL
                                </a>
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Upload className="h-5 w-5" />
                                Import Database
                            </CardTitle>
                            <CardDescription>Restore from a .sql or .txt file.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleImport} className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label>Target Database</Label>
                                    <Select value={importDb} onValueChange={setImportDb}>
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
                                <div className="space-y-1.5">
                                    <Label>SQL File</Label>
                                    <input
                                        ref={fileRef}
                                        type="file"
                                        accept=".sql,.txt"
                                        className="block w-full text-sm text-muted-foreground file:mr-3 file:rounded file:border-0 file:bg-muted file:px-3 file:py-1.5 file:text-sm file:font-medium"
                                    />
                                </div>

                                {importStatus === 'success' && (
                                    <Badge variant="outline" className="border-green-500 text-green-600">
                                        Imported successfully
                                    </Badge>
                                )}
                                {importStatus && importStatus !== 'success' && (
                                    <Badge variant="outline" className="border-red-500 text-red-600">
                                        {importStatus}
                                    </Badge>
                                )}

                                <Button type="submit" disabled={importLoading || !importDb}>
                                    <Upload className="mr-2 h-4 w-4" />
                                    {importLoading ? 'Importing…' : 'Import'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </MysqlLayout>
    )
}
