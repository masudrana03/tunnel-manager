import { router } from '@inertiajs/react'
import { CheckCircle2 } from 'lucide-react'
import SetupLayout from '@/layouts/setup-layout'
import { Button } from '@/components/ui/button'

export default function SetupDone() {
    return (
        <SetupLayout currentStep={4}>
            <div className='space-y-6 text-center'>
                <div className='flex justify-center'>
                    <CheckCircle2 className='h-16 w-16 text-green-500' />
                </div>
                <div>
                    <h2 className='text-lg font-semibold'>Setup Complete!</h2>
                    <p className='text-sm text-muted-foreground mt-1'>
                        TunnelManager is ready to use. Your first tunnel has been configured.
                    </p>
                </div>
                <Button className='w-full' onClick={() => router.visit(route('dashboard'))}>
                    Go to Dashboard
                </Button>
            </div>
        </SetupLayout>
    )
}
