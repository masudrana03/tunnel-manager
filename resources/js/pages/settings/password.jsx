import { useForm } from '@inertiajs/react'
import SettingsLayout from '@/layouts/settings-layout'

export default function Password() {
    const { data, setData, put, processing, errors, wasSuccessful, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    })

    function submit(e) {
        e.preventDefault()
        put('/user/password', {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => reset(),
        })
    }

    return (
        <SettingsLayout
            title="Password"
            description="Ensure your account is using a strong password."
        >
            <form onSubmit={submit} className="space-y-4">
                <div className="space-y-1">
                    <label className="text-sm font-medium">Current password</label>
                    <input
                        type="password"
                        value={data.current_password}
                        onChange={(e) => setData('current_password', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        autoComplete="current-password"
                    />
                    {errors.current_password && (
                        <p className="text-xs text-destructive">{errors.current_password}</p>
                    )}
                </div>

                <div className="space-y-1">
                    <label className="text-sm font-medium">New password</label>
                    <input
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        autoComplete="new-password"
                    />
                    {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
                </div>

                <div className="space-y-1">
                    <label className="text-sm font-medium">Confirm new password</label>
                    <input
                        type="password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        autoComplete="new-password"
                    />
                </div>

                <div className="flex items-center gap-3">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        {processing ? 'Saving…' : 'Update password'}
                    </button>
                    {wasSuccessful && (
                        <span className="text-sm text-muted-foreground">Updated.</span>
                    )}
                </div>
            </form>
        </SettingsLayout>
    )
}
