import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { ProjectForm } from '@/components/projects/project-form'

export default function ProjectCreate() {
    return (
        <CloudflareLayout>
            <div className='flex flex-1 flex-col gap-4 p-6'>
                <div>
                    <h2 className='text-2xl font-bold tracking-tight'>New Project</h2>
                    <p className='text-muted-foreground'>
                        Add a new Cloudflare tunnel project.
                    </p>
                </div>
                <Card className='max-w-2xl'>
                    <CardHeader>
                        <CardTitle>Project Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ProjectForm submitUrl={route('projects.store')} />
                    </CardContent>
                </Card>
            </div>
        </CloudflareLayout>
    )
}
