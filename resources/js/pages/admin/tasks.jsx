import AppLayout from '@/layouts/app-layout'
import { TasksProvider } from '@/components/tasks/tasks-provider'
import { TasksTable } from '@/components/tasks/tasks-table'
import { TasksDialogs } from '@/components/tasks/tasks-dialogs'
import { TasksPrimaryButtons } from '@/components/tasks/tasks-primary-buttons'
import { tasks } from '@/data/tasks'

export default function TasksPage() {
    return (
        <AppLayout>
            <TasksProvider>
                <div className='flex flex-1 flex-col gap-4 p-6 sm:gap-6'>
                    <div className='flex flex-wrap items-end justify-between gap-2'>
                        <div>
                            <h2 className='text-2xl font-bold tracking-tight'>Tasks</h2>
                            <p className='text-muted-foreground'>
                                Here&apos;s a list of your tasks for this month!
                            </p>
                        </div>
                        <TasksPrimaryButtons />
                    </div>
                    <TasksTable data={tasks} />
                </div>
                <TasksDialogs />
            </TasksProvider>
        </AppLayout>
    )
}
