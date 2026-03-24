import { useForm, Link } from '@inertiajs/react'
import AuthLayout from '@/layouts/auth-layout'

export default function ForgotPassword() {
    const { data, setData, post, processing, errors, wasSuccessful } = useForm({
        email: '',
    })

    function submit(e) {
        e.preventDefault()
        post('/forgot-password')
    }

    return (
        <AuthLayout
            title="Forgot password"
            description="Enter your email and we'll send you a reset link"
        >
            {wasSuccessful ? (
                <p className="text-center text-sm text-muted-foreground">
                    Check your inbox for a password reset link.
                </p>
            ) : (
                <form onSubmit={submit} className="space-y-4">
                    <div className="space-y-1">
                        <label className="text-sm font-medium">Email</label>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                            placeholder="you@example.com"
                            autoFocus
                        />
                        {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        {processing ? 'Sending…' : 'Send reset link'}
                    </button>

                    <p className="text-center text-sm text-muted-foreground">
                        <Link href="/login" className="text-primary hover:underline">
                            Back to login
                        </Link>
                    </p>
                </form>
            )}
        </AuthLayout>
    )
}
