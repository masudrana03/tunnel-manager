import { useState } from 'react'
import { toast } from 'sonner'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Button } from '@/components/ui/button'
import { Loader2 } from 'lucide-react'

export function ProjectSwitcherDialog({ open, onOpenChange, config, projects, onSwitched }) {
    const [selectedProjectId, setSelectedProjectId] = useState(
        config?.active_project_id ? String(config.active_project_id) : '',
    )
    const [loading, setLoading] = useState(false)

    const handleSwitch = async () => {
        if (!selectedProjectId || !config) return

        setLoading(true)
        try {
            await axios.post(route('tunnel-configs.switch', { config: config.id, project: selectedProjectId }))
            toast.success('Project switched successfully')
            onOpenChange(false)
            if (onSwitched) onSwitched()
        } catch {
            toast.error('Failed to switch project')
        } finally {
            setLoading(false)
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Switch Project</DialogTitle>
                    <DialogDescription>
                        Change which local project <strong>{config?.domain}</strong> points to.
                    </DialogDescription>
                </DialogHeader>
                <div className='py-2'>
                    <Select value={selectedProjectId} onValueChange={setSelectedProjectId}>
                        <SelectTrigger>
                            <SelectValue placeholder='Select a project...' />
                        </SelectTrigger>
                        <SelectContent>
                            {projects.map((project) => (
                                <SelectItem key={project.id} value={String(project.id)}>
                                    {project.name}
                                    <span className='ml-2 text-xs text-muted-foreground'>
                                        :{project.local_port}
                                    </span>
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <DialogFooter>
                    <Button variant='outline' onClick={() => onOpenChange(false)}>
                        Cancel
                    </Button>
                    <Button onClick={handleSwitch} disabled={loading || !selectedProjectId}>
                        {loading && <Loader2 className='mr-2 h-4 w-4 animate-spin' />}
                        Switch
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    )
}
