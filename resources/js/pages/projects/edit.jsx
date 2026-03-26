import CloudflareLayout from '@/layouts/cloudflare-layout'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { ProjectForm } from '@/components/projects/project-form'

export default function ProjectEdit({ project }) {
    return (
        <CloudflareLayout>
            <div className='flex flex-1 flex-col gap-4 p-6'>
                <div>
                    <h2 className='text-2xl font-bold tracking-tight'>Edit Project</h2>
                    <p className='text-muted-foreground'>
                        Update the configuration for <strong>{project.name}</strong>.
                    </p>
                </div>
                <Card className='max-w-2xl'>
                    <CardHeader>
                        <CardTitle>Project Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ProjectForm
                            project={project}
                            submitUrl={route('projects.update', project.id)}
                            method='put'
                        />
                    </CardContent>
                </Card>
            </div>
        </CloudflareLayout>
    )
}
