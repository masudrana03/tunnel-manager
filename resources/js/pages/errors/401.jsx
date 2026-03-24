import { Link } from '@inertiajs/react'
import { Button } from '@/components/ui/button'

export default function Error401() {
    return (
        <div className='h-svh'>
            <div className='m-auto flex h-full w-full flex-col items-center justify-center gap-2'>
                <h1 className='text-[7rem] leading-tight font-bold'>401</h1>
                <span className='font-medium'>Unauthorized Access</span>
                <p className='text-center text-muted-foreground'>
                    Please log in with the appropriate credentials <br /> to access this resource.
                </p>
                <div className='mt-6 flex gap-4'>
                    <Button variant='outline' asChild>
                        <Link href='/dashboard'>Go Back</Link>
                    </Button>
                    <Button asChild>
                        <Link href='/dashboard'>Back to Home</Link>
                    </Button>
                </div>
            </div>
        </div>
    )
}
