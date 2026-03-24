import { useForm } from '@inertiajs/react'
import AuthLayout from '@/layouts/auth-layout'

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors } = useForm({
        password: '',
    })

    function submit(e) {
        e.preventDefault()
        post('/user/confirm-password')
    }

    return (
        <AuthLayout
            title="Confirm password"
            description="Please confirm your password before continuing."
        >
            <form onSubmit={submit} className="space-y-4">
                <div className="space-y-1">
                    <label className="text-sm font-medium">Password</label>
                    <input
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        autoFocus
                    />
                    {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    {processing ? 'Confirming…' : 'Confirm password'}
                </button>
            </form>
        </AuthLayout>
    )
}
