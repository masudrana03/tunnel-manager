import { Mail, UserPlus } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { useUsers } from './users-provider'

export function UsersPrimaryButtons() {
    const { setOpen } = useUsers()
    return (
        <div className='flex gap-2'>
            <Button variant='outline' onClick={() => setOpen('invite')}>
                <Mail className='mr-1 size-4' />
                Invite User
            </Button>
            <Button onClick={() => setOpen('add')}>
                <UserPlus className='mr-1 size-4' />
                Add User
            </Button>
        </div>
    )
}
