import { SetupSteps } from '@/components/setup/setup-steps'

export default function SetupLayout({ children, currentStep }) {
    return (
        <div className='min-h-screen bg-background flex items-center justify-center p-4'>
            <div className='w-full max-w-lg space-y-6'>
                <div className='text-center'>
                    <h1 className='text-2xl font-bold tracking-tight'>TunnelManager Setup</h1>
                    <p className='text-sm text-muted-foreground mt-1'>
                        Configure cloudflared to get started
                    </p>
                </div>
                <SetupSteps currentStep={currentStep} />
                <div className='rounded-lg border bg-card p-6 shadow-sm'>
                    {children}
                </div>
            </div>
        </div>
    )
}
