import AppLayout from '@/layouts/app-layout'
import { NodeNav } from '@/components/node/node-nav'

export default function NodeLayout({ children }) {
    return (
        <AppLayout>
            <NodeNav />
            {children}
        </AppLayout>
    )
}
