import { useState } from 'react'
import AppLayout from '@/layouts/app-layout'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { PhpSection } from '@/components/settings/php-section'
import { ComposerSection } from '@/components/settings/composer-section'

export default function PhpComposerPage({ initialStatus }) {
    const [status, setStatus] = useState(initialStatus)

    const handleStatusUpdate = async () => {
        try {
            const { data } = await axios.get(route('php.status'))
            setStatus(data)
        } catch {
            // Ignore error
        }
    }

    return (
        <AppLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">PHP & Composer</h1>
                    <p className="text-muted-foreground">Manage PHP versions and Composer dependencies.</p>
                </div>

                <Tabs defaultValue="php">
                    <TabsList>
                        <TabsTrigger value="php">PHP Version</TabsTrigger>
                        <TabsTrigger value="composer">Composer</TabsTrigger>
                    </TabsList>
                    <TabsContent value="php">
                        <PhpSection initialStatus={status} onStatusUpdate={handleStatusUpdate} />
                    </TabsContent>
                    <TabsContent value="composer">
                        <ComposerSection initialStatus={status} onStatusUpdate={handleStatusUpdate} />
                    </TabsContent>
                </Tabs>
            </div>
        </AppLayout>
    )
}
