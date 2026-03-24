import { CheckIcon } from 'lucide-react'
import { cn } from '@/lib/utils'

const STEPS = [
    { number: 1, label: 'Install' },
    { number: 2, label: 'Login' },
    { number: 3, label: 'Tunnel' },
    { number: 4, label: 'Done' },
]

export function SetupSteps({ currentStep }) {
    return (
        <div className='flex items-center justify-center gap-0'>
            {STEPS.map((step, index) => (
                <div key={step.number} className='flex items-center'>
                    <div className='flex flex-col items-center gap-1'>
                        <div
                            className={cn(
                                'flex h-8 w-8 items-center justify-center rounded-full border-2 text-sm font-medium transition-colors',
                                step.number < currentStep &&
                                    'border-primary bg-primary text-primary-foreground',
                                step.number === currentStep &&
                                    'border-primary bg-background text-primary',
                                step.number > currentStep &&
                                    'border-muted-foreground/30 bg-background text-muted-foreground/50',
                            )}
                        >
                            {step.number < currentStep ? (
                                <CheckIcon className='h-4 w-4' />
                            ) : (
                                step.number
                            )}
                        </div>
                        <span
                            className={cn(
                                'text-xs',
                                step.number === currentStep
                                    ? 'text-foreground font-medium'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {step.label}
                        </span>
                    </div>
                    {index < STEPS.length - 1 && (
                        <div
                            className={cn(
                                'mb-5 h-px w-12 mx-1',
                                step.number < currentStep ? 'bg-primary' : 'bg-muted-foreground/30',
                            )}
                        />
                    )}
                </div>
            ))}
        </div>
    )
}
