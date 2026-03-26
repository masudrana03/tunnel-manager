import AppLayout from '@/layouts/app-layout'
import { MysqlNav } from '@/components/mysql/mysql-nav'

export default function MysqlLayout({ children }) {
    return (
        <AppLayout>
            <MysqlNav />
            {children}
        </AppLayout>
    )
}
