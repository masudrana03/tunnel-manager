import { useForm, usePage } from '@inertiajs/react'
import SettingsLayout from '@/layouts/settings-layout'

export default function Profile() {
    const { auth } = usePage().props

    const { data, setData, put, processing, errors, wasSuccessful } = useForm({
        name: auth.user.name,
        email: auth.user.email,
    })

    function submit(e) {
        e.preventDefault()
        put('/user/profile-information', {
            errorBag: 'updateProfileInformation',
            preserveScroll: true,
        })
    }

    return (
        <SettingsLayout
            title="Profile"
            description="Update your name and email address."
        >
            <form onSubmit={submit} className="space-y-4">
                <div className="space-y-1">
                    <label className="text-sm font-medium">Name</label>
                    <input
                        type="text"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    />
                    {errors.name && <p className="text-xs text-destructive">{errors.name}</p>}
                </div>

                <div className="space-y-1">
                    <label className="text-sm font-medium">Email</label>
                    <input
                        type="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    />
                    {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
                </div>

                <div className="flex items-center gap-3">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        {processing ? 'Saving…' : 'Save changes'}
                    </button>
                    {wasSuccessful && (
                        <span className="text-sm text-muted-foreground">Saved.</span>
                    )}
                </div>
            </form>
        </SettingsLayout>
    )
}
