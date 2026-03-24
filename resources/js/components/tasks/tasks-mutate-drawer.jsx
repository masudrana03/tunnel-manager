import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { toast } from 'sonner'
import { Button } from '@/components/ui/button'
import {
    Form,
    FormControl,
    FormField,
    FormItem,
    FormLabel,
    FormMessage,
} from '@/components/ui/form'
import { Input } from '@/components/ui/input'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet'
import { Textarea } from '@/components/ui/textarea'

const taskFormSchema = z.object({
    title: z.string().min(1, 'Title is required.').max(200, 'Title too long.'),
    status: z.enum(['backlog', 'todo', 'in progress', 'done', 'canceled']),
    label: z.enum(['bug', 'feature', 'documentation']),
    priority: z.enum(['low', 'medium', 'high']),
    description: z.string().optional(),
})

export function TasksMutateDrawer({ open, onOpenChange, currentRow }) {
    const isEdit = Boolean(currentRow)

    const form = useForm({
        resolver: zodResolver(taskFormSchema),
        defaultValues: currentRow
            ? {
                  title: currentRow.title,
                  status: currentRow.status,
                  label: currentRow.label,
                  priority: currentRow.priority,
                  description: currentRow.description ?? '',
              }
            : {
                  title: '',
                  status: 'todo',
                  label: 'feature',
                  priority: 'medium',
                  description: '',
              },
    })

    function onSubmit(data) {
        toast.success(isEdit ? 'Task updated successfully.' : 'Task created successfully.')
        console.log(data)
        onOpenChange()
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className='flex flex-col gap-6 sm:max-w-md'>
                <SheetHeader>
                    <SheetTitle>{isEdit ? 'Edit Task' : 'Create Task'}</SheetTitle>
                    <SheetDescription>
                        {isEdit ? 'Update the task details.' : 'Add a new task to your list.'}
                    </SheetDescription>
                </SheetHeader>
                <Form {...form}>
                    <form onSubmit={form.handleSubmit(onSubmit)} className='flex flex-1 flex-col gap-4'>
                        <FormField
                            control={form.control}
                            name='title'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Title</FormLabel>
                                    <FormControl>
                                        <Input placeholder='Task title...' {...field} />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />
                        <div className='grid grid-cols-2 gap-4'>
                            <FormField
                                control={form.control}
                                name='status'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Status</FormLabel>
                                        <Select onValueChange={field.onChange} defaultValue={field.value}>
                                            <FormControl>
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                            </FormControl>
                                            <SelectContent>
                                                <SelectItem value='backlog'>Backlog</SelectItem>
                                                <SelectItem value='todo'>Todo</SelectItem>
                                                <SelectItem value='in progress'>In Progress</SelectItem>
                                                <SelectItem value='done'>Done</SelectItem>
                                                <SelectItem value='canceled'>Canceled</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                            <FormField
                                control={form.control}
                                name='priority'
                                render={({ field }) => (
                                    <FormItem>
                                        <FormLabel>Priority</FormLabel>
                                        <Select onValueChange={field.onChange} defaultValue={field.value}>
                                            <FormControl>
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                            </FormControl>
                                            <SelectContent>
                                                <SelectItem value='low'>Low</SelectItem>
                                                <SelectItem value='medium'>Medium</SelectItem>
                                                <SelectItem value='high'>High</SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <FormMessage />
                                    </FormItem>
                                )}
                            />
                        </div>
                        <FormField
                            control={form.control}
                            name='label'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Label</FormLabel>
                                    <Select onValueChange={field.onChange} defaultValue={field.value}>
                                        <FormControl>
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                        </FormControl>
                                        <SelectContent>
                                            <SelectItem value='bug'>Bug</SelectItem>
                                            <SelectItem value='feature'>Feature</SelectItem>
                                            <SelectItem value='documentation'>Documentation</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />
                        <FormField
                            control={form.control}
                            name='description'
                            render={({ field }) => (
                                <FormItem>
                                    <FormLabel>Description</FormLabel>
                                    <FormControl>
                                        <Textarea
                                            placeholder='Optional description...'
                                            className='resize-none'
                                            rows={4}
                                            {...field}
                                        />
                                    </FormControl>
                                    <FormMessage />
                                </FormItem>
                            )}
                        />
                        <SheetFooter className='mt-auto'>
                            <Button type='button' variant='outline' onClick={onOpenChange}>
                                Cancel
                            </Button>
                            <Button type='submit'>{isEdit ? 'Save changes' : 'Create task'}</Button>
                        </SheetFooter>
                    </form>
                </Form>
            </SheetContent>
        </Sheet>
    )
}
