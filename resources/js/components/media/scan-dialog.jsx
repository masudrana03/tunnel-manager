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
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Checkbox } from '@/components/ui/checkbox'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Loader2, FolderOpen, AlertCircle } from 'lucide-react'
import { toast } from 'sonner'

export default function ScanDialog({ open, onOpenChange, onComplete }) {
    const [paths, setPaths] = useState([])
    const [newPath, setNewPath] = useState('')
    const [scanning, setScanning] = useState(false)
    const [includeSubdirs, setIncludeSubdirs] = useState(true)
    const [error, setError] = useState(null)

    const handleAddPath = () => {
        if (newPath && !paths.includes(newPath)) {
            setPaths([...paths, newPath])
            setNewPath('')
        }
    }

    const handleRemovePath = (path) => {
        setPaths(paths.filter(p => p !== path))
    }

    const handleScan = async () => {
        if (paths.length === 0) {
            setError('Please add at least one folder to scan')
            return
        }

        setScanning(true)
        setError(null)

        try {
            const response = await router.post(route('media.scan'), {
                paths: paths,
            }, {
                onSuccess: (page) => {
                    const success = page.props.flash?.success
                    if (success) {
                        toast.success(success)
                        onComplete({
                            count: 0, // Will be updated from flash
                            images: 0,
                            videos: 0,
                        })
                        onOpenChange(false)
                        setPaths([])
                    }
                },
                onError: (errors) => {
                    setError(errors.message || 'Failed to scan folders')
                },
                onFinish: () => {
                    setScanning(false)
                },
            })
        } catch (error) {
            setError('Failed to scan folders')
            setScanning(false)
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Scan Folders for Media</DialogTitle>
                    <DialogDescription>
                        Add folders to scan for photos and videos. The media will be indexed for quick searching.
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4 py-4">
                    {error && (
                        <Alert variant="destructive">
                            <AlertCircle className="h-4 w-4" />
                            <AlertDescription>{error}</AlertDescription>
                        </Alert>
                    )}

                    <div className="space-y-2">
                        <Label htmlFor="path">Folder Path</Label>
                        <div className="flex gap-2">
                            <Input
                                id="path"
                                placeholder="/home/user/Pictures"
                                value={newPath}
                                onChange={(e) => setNewPath(e.target.value)}
                                onKeyPress={(e) => {
                                    if (e.key === 'Enter') {
                                        handleAddPath()
                                    }
                                }}
                            />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={handleAddPath}
                            >
                                <FolderOpen className="h-4 w-4" />
                                Add
                            </Button>
                        </div>
                    </div>

                    {paths.length > 0 && (
                        <div className="space-y-2">
                            <Label>Folders to Scan</Label>
                            <div className="flex flex-wrap gap-2">
                                {paths.map((path) => (
                                    <Badge
                                        key={path}
                                        variant="secondary"
                                        className="cursor-pointer"
                                        onClick={() => handleRemovePath(path)}
                                    >
                                        {path}
                                        <span className="ml-1">×</span>
                                    </Badge>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="flex items-center space-x-2">
                        <Checkbox
                            id="subdirs"
                            checked={includeSubdirs}
                            onCheckedChange={setIncludeSubdirs}
                        />
                        <Label
                            htmlFor="subdirs"
                            className="text-sm font-normal cursor-pointer"
                        >
                            Include subdirectories
                        </Label>
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                        disabled={scanning}
                    >
                        Cancel
                    </Button>
                    <Button
                        onClick={handleScan}
                        disabled={scanning || paths.length === 0}
                    >
                        {scanning ? (
                            <>
                                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                Scanning...
                            </>
                        ) : (
                            <>
                                <FolderOpen className="mr-2 h-4 w-4" />
                                Start Scan
                            </>
                        )}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    )
}
