import AppLayout from '@/layouts/app-layout'
import { UsersProvider } from '@/components/users/users-provider'
import { UsersTable } from '@/components/users/users-table'
import { UsersDialogs } from '@/components/users/users-dialogs'
import { UsersPrimaryButtons } from '@/components/users/users-primary-buttons'
import { users } from '@/data/users'

export default function UsersPage() {
    return (
        <AppLayout>
            <UsersProvider>
                <div className='flex flex-1 flex-col gap-4 p-6 sm:gap-6'>
                    <div className='flex flex-wrap items-end justify-between gap-2'>
                        <div>
                            <h2 className='text-2xl font-bold tracking-tight'>User List</h2>
                            <p className='text-muted-foreground'>
                                Manage your users and their roles here.
                            </p>
                        </div>
                        <UsersPrimaryButtons />
                    </div>
                    <UsersTable data={users} />
                </div>
                <UsersDialogs />
            </UsersProvider>
        </AppLayout>
    )
}
