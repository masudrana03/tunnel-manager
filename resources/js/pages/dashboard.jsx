import { Bar, BarChart, ResponsiveContainer, XAxis, YAxis } from 'recharts'
import { DollarSign, Users, CreditCard, Activity, Download } from 'lucide-react'
import AppLayout from '@/layouts/app-layout'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs'
import { AnalyticsChart } from '@/components/dashboard/analytics-chart'

// ── Overview Bar Chart ───────────────────────────────────────────────────────

const chartData = [
    { name: 'Jan', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Feb', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Mar', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Apr', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'May', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Jun', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Jul', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Aug', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Sep', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Oct', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Nov', total: Math.floor(Math.random() * 5000) + 1000 },
    { name: 'Dec', total: Math.floor(Math.random() * 5000) + 1000 },
]

function OverviewChart() {
    return (
        <ResponsiveContainer width='100%' height={350}>
            <BarChart data={chartData}>
                <XAxis
                    dataKey='name'
                    stroke='#888888'
                    fontSize={12}
                    tickLine={false}
                    axisLine={false}
                />
                <YAxis
                    stroke='#888888'
                    fontSize={12}
                    tickLine={false}
                    axisLine={false}
                    tickFormatter={(value) => `$${value}`}
                />
                <Bar
                    dataKey='total'
                    fill='currentColor'
                    radius={[4, 4, 0, 0]}
                    className='fill-primary'
                />
            </BarChart>
        </ResponsiveContainer>
    )
}

// ── Recent Sales ─────────────────────────────────────────────────────────────

const recentSales = [
    { initials: 'OM', name: 'Olivia Martin', email: 'olivia.martin@email.com', amount: '+$1,999.00' },
    { initials: 'JL', name: 'Jackson Lee', email: 'jackson.lee@email.com', amount: '+$39.00' },
    { initials: 'IN', name: 'Isabella Nguyen', email: 'isabella.nguyen@email.com', amount: '+$299.00' },
    { initials: 'WK', name: 'William Kim', email: 'will@email.com', amount: '+$99.00' },
    { initials: 'SD', name: 'Sofia Davis', email: 'sofia.davis@email.com', amount: '+$39.00' },
]

// ── Stat Cards ───────────────────────────────────────────────────────────────

const statCards = [
    { title: 'Total Revenue', value: '$45,231.89', change: '+20.1% from last month', icon: DollarSign },
    { title: 'Subscriptions', value: '+2350', change: '+180.1% from last month', icon: Users },
    { title: 'Sales', value: '+12,234', change: '+19% from last month', icon: CreditCard },
    { title: 'Active Now', value: '+573', change: '+201 since last hour', icon: Activity },
]

// ── Dashboard ────────────────────────────────────────────────────────────────

export default function Dashboard() {
    return (
        <AppLayout>
            <div className='flex flex-col gap-4 p-6'>
                {/* Page header */}
                <div className='flex items-center justify-between'>
                    <h1 className='text-2xl font-bold tracking-tight'>Dashboard</h1>
                    <Button>
                        <Download className='mr-2 size-4' />
                        Download
                    </Button>
                </div>

                {/* Sub-tabs */}
                <Tabs defaultValue='overview' className='space-y-4'>
                    <div className='w-full overflow-x-auto pb-2'>
                        <TabsList>
                            <TabsTrigger value='overview'>Overview</TabsTrigger>
                            <TabsTrigger value='analytics'>Analytics</TabsTrigger>
                            <TabsTrigger value='reports' disabled>
                                Reports
                            </TabsTrigger>
                            <TabsTrigger value='notifications' disabled>
                                Notifications
                            </TabsTrigger>
                        </TabsList>
                    </div>

                    <TabsContent value='overview' className='mt-4 flex flex-col gap-4'>
                        {/* Stat cards */}
                        <div className='grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4'>
                            {statCards.map((card) => {
                                const Icon = card.icon
                                return (
                                    <Card key={card.title}>
                                        <CardHeader className='flex flex-row items-center justify-between space-y-0 pb-2'>
                                            <CardTitle className='text-sm font-medium'>
                                                {card.title}
                                            </CardTitle>
                                            <Icon className='h-4 w-4 text-muted-foreground' />
                                        </CardHeader>
                                        <CardContent>
                                            <div className='text-2xl font-bold'>{card.value}</div>
                                            <p className='text-xs text-muted-foreground'>{card.change}</p>
                                        </CardContent>
                                    </Card>
                                )
                            })}
                        </div>

                        {/* Chart + Recent Sales */}
                        <div className='grid grid-cols-1 gap-4 lg:grid-cols-7'>
                            <Card className='col-span-1 lg:col-span-4'>
                                <CardHeader>
                                    <CardTitle>Overview</CardTitle>
                                </CardHeader>
                                <CardContent className='ps-2'>
                                    <OverviewChart />
                                </CardContent>
                            </Card>

                            <Card className='col-span-1 lg:col-span-3'>
                                <CardHeader>
                                    <CardTitle>Recent Sales</CardTitle>
                                    <CardDescription>You made 265 sales this month.</CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <div className='space-y-8'>
                                        {recentSales.map((sale) => (
                                            <div key={sale.initials} className='flex items-center gap-4'>
                                                <Avatar className='h-9 w-9'>
                                                    <AvatarFallback>{sale.initials}</AvatarFallback>
                                                </Avatar>
                                                <div className='flex flex-1 flex-wrap items-center justify-between'>
                                                    <div className='space-y-1'>
                                                        <p className='text-sm leading-none font-medium'>{sale.name}</p>
                                                        <p className='text-sm text-muted-foreground'>{sale.email}</p>
                                                    </div>
                                                    <div className='font-medium'>{sale.amount}</div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </TabsContent>

                    <TabsContent value='analytics' className='space-y-4'>
                        <div className='grid gap-4 lg:grid-cols-7'>
                            <Card className='col-span-1 lg:col-span-4'>
                                <CardHeader>
                                    <CardTitle>Weekly Clicks</CardTitle>
                                    <CardDescription>Clicks vs unique visitors this week.</CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <AnalyticsChart />
                                </CardContent>
                            </Card>
                            <Card className='col-span-1 lg:col-span-3'>
                                <CardHeader>
                                    <CardTitle>Top Pages</CardTitle>
                                    <CardDescription>Most visited pages this week.</CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <div className='space-y-4'>
                                        {[
                                            { page: '/dashboard', visits: 1423 },
                                            { page: '/users', visits: 891 },
                                            { page: '/tasks', visits: 654 },
                                            { page: '/apps', visits: 432 },
                                            { page: '/chats', visits: 321 },
                                        ].map((item) => (
                                            <div key={item.page} className='flex items-center justify-between'>
                                                <p className='text-sm font-medium'>{item.page}</p>
                                                <p className='text-sm text-muted-foreground'>{item.visits.toLocaleString()} visits</p>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </TabsContent>
                </Tabs>
            </div>
        </AppLayout>
    )
}
