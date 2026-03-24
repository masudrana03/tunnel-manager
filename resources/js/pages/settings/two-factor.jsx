import { useForm, router } from '@inertiajs/react'
import SettingsLayout from '@/layouts/settings-layout'

export default function TwoFactor({ twoFactorEnabled, twoFactorPending, qrCode, secretKey, recoveryCodes }) {
    const confirmForm = useForm({ code: '' })

    function enableTwoFactor() {
        router.post('/user/two-factor-authentication', {}, { preserveScroll: true })
    }

    function disableTwoFactor() {
        router.delete('/user/two-factor-authentication', { preserveScroll: true })
    }

    function regenerateRecoveryCodes() {
        router.post('/user/two-factor-recovery-codes', {}, { preserveScroll: true })
    }

    function confirmTwoFactor(e) {
        e.preventDefault()
        confirmForm.post('/user/confirmed-two-factor-authentication', {
            preserveScroll: true,
            onSuccess: () => confirmForm.reset(),
        })
    }

    return (
        <SettingsLayout
            title="Two-Factor Authentication"
            description="Add an extra layer of security to your account using a TOTP app."
        >
            {/* Not enabled */}
            {!twoFactorEnabled && !twoFactorPending && (
                <div className="space-y-4">
                    <p className="text-sm text-muted-foreground">
                        Two-factor authentication is currently <span className="font-medium text-foreground">disabled</span>.
                    </p>
                    <button
                        onClick={enableTwoFactor}
                        className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Enable 2FA
                    </button>
                </div>
            )}

            {/* Pending confirmation — show QR code */}
            {twoFactorPending && (
                <div className="space-y-6">
                    <p className="text-sm text-muted-foreground">
                        Scan the QR code below with your authenticator app, then enter the generated code to confirm.
                    </p>

                    <div
                        className="w-fit rounded-md border p-3"
                        dangerouslySetInnerHTML={{ __html: qrCode }}
                    />

                    {secretKey && (
                        <div className="space-y-1">
                            <p className="text-xs text-muted-foreground">
                                Can't scan the code? Use this setup key:
                            </p>
                            <code className="rounded bg-muted px-2 py-1 text-xs font-mono">{secretKey}</code>
                        </div>
                    )}

                    <form onSubmit={confirmTwoFactor} className="space-y-3">
                        <div className="space-y-1">
                            <label className="text-sm font-medium">Confirmation code</label>
                            <input
                                type="text"
                                inputMode="numeric"
                                value={confirmForm.data.code}
                                onChange={(e) => confirmForm.setData('code', e.target.value)}
                                className="w-48 rounded-md border bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                                placeholder="000000"
                            />
                            {confirmForm.errors.code && (
                                <p className="text-xs text-destructive">{confirmForm.errors.code}</p>
                            )}
                        </div>
                        <div className="flex gap-3">
                            <button
                                type="submit"
                                disabled={confirmForm.processing}
                                className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                            >
                                {confirmForm.processing ? 'Confirming…' : 'Confirm & enable'}
                            </button>
                            <button
                                type="button"
                                onClick={disableTwoFactor}
                                className="rounded-md border px-4 py-2 text-sm font-medium hover:bg-accent"
                            >
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Fully enabled */}
            {twoFactorEnabled && (
                <div className="space-y-6">
                    <p className="text-sm text-muted-foreground">
                        Two-factor authentication is <span className="font-medium text-foreground">enabled</span>.
                    </p>

                    {recoveryCodes.length > 0 && (
                        <div className="space-y-2">
                            <p className="text-sm font-medium">Recovery codes</p>
                            <p className="text-xs text-muted-foreground">
                                Store these somewhere safe. Each code can only be used once.
                            </p>
                            <div className="rounded-md border bg-muted p-3">
                                <ul className="space-y-1">
                                    {recoveryCodes.map((code) => (
                                        <li key={code} className="font-mono text-xs">
                                            {code}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                            <button
                                onClick={regenerateRecoveryCodes}
                                className="text-xs text-muted-foreground hover:text-foreground underline"
                            >
                                Regenerate recovery codes
                            </button>
                        </div>
                    )}

                    <button
                        onClick={disableTwoFactor}
                        className="rounded-md border border-destructive px-4 py-2 text-sm font-medium text-destructive hover:bg-destructive/10"
                    >
                        Disable 2FA
                    </button>
                </div>
            )}
        </SettingsLayout>
    )
}
