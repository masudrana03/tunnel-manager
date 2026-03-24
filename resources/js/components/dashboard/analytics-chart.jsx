import { Area, AreaChart, ResponsiveContainer, XAxis, YAxis } from 'recharts'

const data = [
    { name: 'Mon', clicks: 450, uniques: 320 },
    { name: 'Tue', clicks: 780, uniques: 590 },
    { name: 'Wed', clicks: 620, uniques: 430 },
    { name: 'Thu', clicks: 890, uniques: 670 },
    { name: 'Fri', clicks: 740, uniques: 510 },
    { name: 'Sat', clicks: 380, uniques: 250 },
    { name: 'Sun', clicks: 290, uniques: 190 },
]

export function AnalyticsChart() {
    return (
        <ResponsiveContainer width='100%' height={300}>
            <AreaChart data={data}>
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
                />
                <Area
                    type='monotone'
                    dataKey='clicks'
                    stroke='currentColor'
                    className='text-primary'
                    fill='currentColor'
                    fillOpacity={0.15}
                />
                <Area
                    type='monotone'
                    dataKey='uniques'
                    stroke='currentColor'
                    className='text-muted-foreground'
                    fill='currentColor'
                    fillOpacity={0.1}
                />
            </AreaChart>
        </ResponsiveContainer>
    )
}
