import { useState } from 'react'
import { router } from '@inertiajs/react'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import { Layers, FolderTree, Calendar, SortAsc, AlertCircle, CheckCircle2 } from 'lucide-react'
import { toast } from 'sonner'
import axios from 'axios'

export default function OrganizeDialog({
    open,
    onOpenChange,
    currentPath,
    onSuccess,
}) {
    const [loading, setLoading] = useState(false)
    const [method, setMethod] = useState('type')
    const [dryRun, setDryRun] = useState(true)
    const [preview, setPreview] = useState(null)
    const [error, setError] = useState(null)

    const methods = [
        {
            value: 'type',
            label: 'By File Type',
            description: 'Group files by type (images, videos, documents, etc.)',
            icon: <FolderTree className="h-5 w-5" />,
        },
        {
            value: 'name',
            label: 'By Name',
            description: 'Organize files alphabetically (A-Z folders)',
            icon: <SortAsc className="h-5 w-5" />,
        },
        {
            value: 'date',
            label: 'By Date',
            description: 'Group files by date (Year/Month folders)',
            icon: <Calendar className="h-5 w-5" />,
        },
    ]

    const loadPreview = async () => {
        setLoading(true)
        setError(null)
        setPreview(null)

        try {
            const response = await router.post(
                route('files.organize'),
                {
                    path: currentPath,
                    method,
                    dry_run: true,
                },
                {
                    onSuccess: (page) => {
                        const data = page.props.response || {}
                        if (data.success) {
                            setPreview(data)
                            toast.success('Preview loaded')
                        } else {
                            setError(data.error || 'Failed to load preview')
                        }
                    },
                    onError: (errors) => {
                        setError(Object.values(errors).join(', '))
                    },
                    onFinish: () => setLoading(false),
                },
            )
        } catch (err) {
            setError(err.message)
            setLoading(false)
        }
    }

    const handleOrganize = async () => {
        setLoading(true)
        setError(null)

        try {
            const response = await router.post(
                route('files.organize'),
                {
                    path: currentPath,
                    method,
                    dry_run: false,
                },
                {
                    onSuccess: (page) => {
                        const data = page.props.response || {}
                        if (data.success) {
                            toast.success(`Organized ${data.total_files} files`)
                            onOpenChange(false)
                            onSuccess()
                        } else {
                            setError(data.error || 'Failed to organize files')
                        }
                    },
                    onError: (errors) => {
                        setError(Object.values(errors).join(', '))
                    },
                    onFinish: () => setLoading(false),
                },
            )
        } catch (err) {
            setError(err.message)
            setLoading(false)
        }
    }

    const selectedMethod = methods.find((m) => m.value === method)

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <Layers className="h-5 w-5" />
                        Organize Files
                    </DialogTitle>
                    <DialogDescription>
                        Organize files in{' '}
                        <code className="rounded bg-muted px-1.5 py-0.5 text-sm">
                            {currentPath}
                        </code>
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4">
                    <RadioGroup value={method} onValueChange={setMethod}>
                        {methods.map((m) => (
                            <div
                                key={m.value}
                                className={`flex items-start space-x-3 rounded-lg border p-4 transition-colors hover:bg-accent ${
                                    method === m.value ? 'border-primary' : 'border-border'
                                }`}
                            >
                                <RadioGroupItem value={m.value} id={m.value} />
                                <Label
                                    htmlFor={m.value}
                                    className="flex flex-1 cursor-pointer gap-3"
                                >
                                    {m.icon}
                                    <div className="flex-1">
                                        <div className="font-medium">{m.label}</div>
                                        <div className="text-sm text-muted-foreground">
                                            {m.description}
                                        </div>
                                    </div>
                                </Label>
                            </div>
                        ))}
                    </RadioGroup>

                    <div className="flex items-center justify-between rounded-lg border p-4">
                        <div className="flex items-center gap-3">
                            <CheckCircle2 className="h-5 w-5 text-muted-foreground" />
                            <div>
                                <div className="font-medium">Preview Mode</div>
                                <div className="text-sm text-muted-foreground">
                                    See what will happen without making changes
                                </div>
                            </div>
                        </div>
                        <Switch checked={dryRun} onCheckedChange={setDryRun} />
                    </div>

                    {error && (
                        <Alert variant="destructive">
                            <AlertCircle className="h-4 w-4" />
                            <AlertDescription>{error}</AlertDescription>
                        </Alert>
                    )}

                    {preview && (
                        <Alert>
                            <CheckCircle2 className="h-4 w-4" />
                            <AlertDescription>
                                <div className="font-medium">Preview Results</div>
                                <div className="mt-2 text-sm">
                                    {preview.dry_run && (
                                        <p className="mb-2">
                                            This is a preview. No files will be moved until
                                            you click "Organize" with preview mode off.
                                        </p>
                                    )}
                                    <div className="space-y-2">
                                        {Object.entries(preview.groups).map(
                                            ([group, files]) => (
                                                <div key={group} className="flex items-start gap-2">
                                                    <Badge variant="outline">{group}</Badge>
                                                    <span className="text-muted-foreground">
                                                        {Array.isArray(files)
                                                            ? files.length
                                                            : 0}{' '}
                                                        files
                                                    </span>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                    <div className="mt-2 font-medium">
                                        Total: {preview.total_files} files
                                    </div>
                                </div>
                            </AlertDescription>
                        </Alert>
                    )}
                </div>

                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => {
                            setPreview(null)
                            setError(null)
                        }}
                        disabled={loading}
                    >
                        Clear Preview
                    </Button>
                    <Button
                        variant="outline"
                        onClick={loadPreview}
                        disabled={loading || !dryRun}
                    >
                        {loading ? 'Loading...' : 'Preview'}
                    </Button>
                    {!dryRun && (
                        <Button onClick={handleOrganize} disabled={loading}>
                            {loading ? 'Organizing...' : 'Organize'}
                        </Button>
                    )}
                    {dryRun && preview && (
                        <Button
                            onClick={() => {
                                setDryRun(false)
                                handleOrganize()
                            }}
                            disabled={loading}
                        >
                            {loading ? 'Organizing...' : 'Organize'}
                        </Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    )
}
