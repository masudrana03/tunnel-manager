import { useState } from 'react'
import SettingsLayout from '@/layouts/settings-layout'
import { ContentSection } from '@/components/settings/content-section'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { PhpSection } from '@/components/settings/php-section'
import { ComposerSection } from '@/components/settings/composer-section'

export default function PhpComposerSettings({ initialStatus }) {
    const [status, setStatus] = useState(initialStatus)

    const handleStatusUpdate = async () => {
        try {
            const { data } = await axios.get(route('settings.php-composer.status'))
            setStatus(data)
        } catch {
            // Ignore error
        }
    }

    return (
        <SettingsLayout
            title="PHP & Composer"
            description="Manage PHP versions and Composer dependencies."
        >
            <Tabs defaultValue="php">
                <TabsList>
                    <TabsTrigger value="php">PHP Version</TabsTrigger>
                    <TabsTrigger value="composer">Composer</TabsTrigger>
                </TabsList>
                <TabsContent value="php">
                    <ContentSection title="PHP Version" desc="Manage installed PHP versions.">
                        <PhpSection initialStatus={status} onStatusUpdate={handleStatusUpdate} />
                    </ContentSection>
                </TabsContent>
                <TabsContent value="composer">
                    <ContentSection title="Composer" desc="Manage Composer packages and operations.">
                        <ComposerSection initialStatus={status} onStatusUpdate={handleStatusUpdate} />
                    </ContentSection>
                </TabsContent>
            </Tabs>
        </SettingsLayout>
    )
}
