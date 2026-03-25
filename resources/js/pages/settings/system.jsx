import { useState } from 'react'
import { useForm } from '@inertiajs/react'
import { Eye, EyeOff, ShieldCheck, Trash2 } from 'lucide-react'
import SettingsLayout from '@/layouts/settings-layout'
import { Button } from '@/components/ui/button'

export default function SystemSettings({ hasPassword }) {
    const [show, setShow] = useState(false)

    const { data, setData, post, processing, wasSuccessful, reset } = useForm({
        password: '',
    })

    function submit(e) {
        e.preventDefault()
        post(route('settings.system.sudo-password'), {
            preserveScroll: true,
            onSuccess: () => reset(),
        })
    }

    function clear(e) {
        e.preventDefault()
        post(route('settings.system.sudo-password'), {
            data: { password: '' },
            preserveScroll: true,
        })
    }

    return (
        <SettingsLayout
            title="System"
            description="Configure system-level settings for this device."
        >
            <div className="space-y-6">
                <div className="space-y-1">
                    <h3 className="text-sm font-semibold">Sudo Password</h3>
                    <p className="text-xs text-muted-foreground">
                        Used to run privileged commands (e.g. switching PHP versions via{' '}
                        <code className="font-mono">update-alternatives</code>). Stored encrypted
                        on this device only.
                    </p>
                </div>

                {hasPassword && (
                    <div className="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
                        <ShieldCheck className="h-4 w-4 shrink-0" />
                        Password saved. Enter a new one below to replace it.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <div className="space-y-1">
                        <label className="text-sm font-medium">
                            {hasPassword ? 'New password' : 'Password'}
                        </label>
                        <div className="relative">
                            <input
                                type={show ? 'text' : 'password'}
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                placeholder="Enter your system sudo password"
                                className="w-full rounded-md border bg-background px-3 py-2 pr-10 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                                autoComplete="off"
                            />
                            <button
                                type="button"
                                onClick={() => setShow((s) => !s)}
                                className="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                tabIndex={-1}
                            >
                                {show ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                            </button>
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <Button type="submit" size="sm" disabled={processing || !data.password}>
                            {processing ? 'Saving…' : 'Save password'}
                        </Button>

                        {hasPassword && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={clear}
                                className="text-destructive hover:text-destructive"
                            >
                                <Trash2 className="h-3.5 w-3.5 mr-1.5" />
                                Clear
                            </Button>
                        )}

                        {wasSuccessful && (
                            <span className="text-sm text-muted-foreground">Saved.</span>
                        )}
                    </div>
                </form>
            </div>
        </SettingsLayout>
    )
}
