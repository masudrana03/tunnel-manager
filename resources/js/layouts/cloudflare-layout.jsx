import AppLayout from '@/layouts/app-layout'
import { CloudflareNav } from '@/components/cloudflare/cloudflare-nav'

export default function CloudflareLayout({ children }) {
    return (
        <AppLayout>
            <CloudflareNav />
            {children}
        </AppLayout>
    )
}
