import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import AuthLayout from '@/layouts/auth-layout'

export default function TwoFactorChallenge() {
    const [usingRecoveryCode, setUsingRecoveryCode] = useState(false)

    const { data, setData, post, processing, errors } = useForm({
        code: '',
        recovery_code: '',
    })

    function submit(e) {
        e.preventDefault()
        post('/two-factor-challenge')
    }

    return (
        <AuthLayout
            title="Two-factor authentication"
            description={
                usingRecoveryCode
                    ? 'Enter one of your emergency recovery codes'
                    : 'Enter the code from your authenticator app'
            }
        >
            <form onSubmit={submit} className="space-y-4">
                {usingRecoveryCode ? (
                    <div className="space-y-1">
                        <label className="text-sm font-medium">Recovery code</label>
                        <input
                            type="text"
                            value={data.recovery_code}
                            onChange={(e) => setData('recovery_code', e.target.value)}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                            autoFocus
                        />
                        {errors.recovery_code && (
                            <p className="text-xs text-destructive">{errors.recovery_code}</p>
                        )}
                    </div>
                ) : (
                    <div className="space-y-1">
                        <label className="text-sm font-medium">Authentication code</label>
                        <input
                            type="text"
                            inputMode="numeric"
                            value={data.code}
                            onChange={(e) => setData('code', e.target.value)}
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                            autoFocus
                        />
                        {errors.code && <p className="text-xs text-destructive">{errors.code}</p>}
                    </div>
                )}

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    {processing ? 'Verifying…' : 'Verify'}
                </button>

                <button
                    type="button"
                    onClick={() => setUsingRecoveryCode(!usingRecoveryCode)}
                    className="w-full text-center text-sm text-muted-foreground hover:text-foreground"
                >
                    {usingRecoveryCode ? 'Use authentication code instead' : 'Use a recovery code instead'}
                </button>
            </form>
        </AuthLayout>
    )
}
