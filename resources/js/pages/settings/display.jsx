import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { toast } from 'sonner'
import SettingsLayout from '@/layouts/settings-layout'
import { ContentSection } from '@/components/settings/content-section'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
    Form,
    FormControl,
    FormDescription,
    FormField,
    FormItem,
    FormLabel,
    FormMessage,
} from '@/components/ui/form'

const sidebarItems = [
    { id: 'recents', label: 'Recents' },
    { id: 'home', label: 'Home' },
    { id: 'applications', label: 'Applications' },
    { id: 'desktop', label: 'Desktop' },
    { id: 'downloads', label: 'Downloads' },
    { id: 'documents', label: 'Documents' },
]

const displayFormSchema = z.object({
    items: z.array(z.string()).refine((value) => value.some((item) => item), {
        message: 'You have to select at least one item.',
    }),
})

const defaultValues = { items: ['recents', 'home'] }

function DisplayForm() {
    const form = useForm({
        resolver: zodResolver(displayFormSchema),
        defaultValues,
    })

    function onSubmit(data) {
        toast.success('Display preferences updated.')
        console.log(data)
    }

    return (
        <Form {...form}>
            <form onSubmit={form.handleSubmit(onSubmit)} className='space-y-8'>
                <FormField
                    control={form.control}
                    name='items'
                    render={() => (
                        <FormItem>
                            <div className='mb-4'>
                                <FormLabel className='text-base'>Sidebar</FormLabel>
                                <FormDescription>
                                    Select the items you want to display in the sidebar.
                                </FormDescription>
                            </div>
                            {sidebarItems.map((item) => (
                                <FormField
                                    key={item.id}
                                    control={form.control}
                                    name='items'
                                    render={({ field }) => (
                                        <FormItem
                                            key={item.id}
                                            className='flex flex-row items-start space-x-3 space-y-0'
                                        >
                                            <FormControl>
                                                <Checkbox
                                                    checked={field.value?.includes(item.id)}
                                                    onCheckedChange={(checked) => {
                                                        return checked
                                                            ? field.onChange([...field.value, item.id])
                                                            : field.onChange(
                                                                  field.value?.filter((v) => v !== item.id),
                                                              )
                                                    }}
                                                />
                                            </FormControl>
                                            <FormLabel className='font-normal'>{item.label}</FormLabel>
                                        </FormItem>
                                    )}
                                />
                            ))}
                            <FormMessage />
                        </FormItem>
                    )}
                />
                <Button type='submit'>Update display</Button>
            </form>
        </Form>
    )
}

export default function SettingsDisplay() {
    return (
        <SettingsLayout
            title='Display'
            description='Turn features on or off to control what is displayed in the app.'
        >
            <ContentSection
                title='Display'
                desc='Turn features on or off to control what is displayed in the app.'
            >
                <DisplayForm />
            </ContentSection>
        </SettingsLayout>
    )
}
