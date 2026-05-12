import AppLayout from '@/layouts/app-layout'
import { ValetNav } from '@/components/supra/supra-nav'

export default function ValetLayout({ children }) {
    return (
        <AppLayout>
            <ValetNav />
            {children}
        </AppLayout>
    )
}
